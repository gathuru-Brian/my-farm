<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Dompdf\Dompdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class DashboardExportController extends Controller
{
    public function receipt(Request $request, Order $order): Response
    {
        $user = $request->user();
        $order->load(['customer', 'farm.producer', 'items.product']);

        if ($user->role === 'customer') {
            abort_unless($user->hasPermission('payments') && $order->customer_id === $user->id, 404);
            $items = $order->items;
            $producer = $order->farm?->producer;
            $recipient = $user->full_name;
        } elseif ($user->role === 'producer') {
            abort_unless($user->hasPermission('orders') && $order->items->contains(fn ($item): bool => $item->product?->farm?->producer_id === $user->id), 404);
            $items = $order->items->filter(fn ($item): bool => $item->product?->farm?->producer_id === $user->id);
            $producer = $user;
            $recipient = $order->customer?->full_name ?? 'Customer';
        } else {
            abort(403);
        }

        $subtotal = (float) $items->sum(fn ($item): float => (float) $item->subtotal);
        $deliveryFee = $order->delivery_fee_quoted_at ? (float) $order->delivery_fee : null;
        $data = [
            'order' => $order,
            'items' => $items,
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'total' => $subtotal + ($deliveryFee ?? 0),
            'producer' => $producer,
            'recipient' => $recipient,
            'is_producer_copy' => $user->role === 'producer',
        ];

        return $this->renderPdf(
            'exports.receipt',
            $data,
            "modern-farms-receipt-{$order->id}.pdf",
        );
    }

    public function report(Request $request, string $format): Response|BinaryFileResponse
    {
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);
        $user = $request->user();
        $canExport = $user->role === 'customer'
            ? $user->hasPermission('payments')
            : ($user->role === 'producer' && $user->hasPermission('analytics'));
        abort_unless($canExport, 403);

        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);
        $from = Carbon::parse($data['from'])->startOfDay();
        $to = Carbon::parse($data['to'])->endOfDay();
        abort_if($from->diffInDays($to) > 366, 422, 'Choose a report period of no more than one year.');

        $query = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->with(['customer', 'items.product']);

        if ($user->role === 'customer') {
            $query->where('customer_id', $user->id);
        } else {
            $query->whereHas('items.product.farm', fn (Builder $farms): Builder => $farms->where('producer_id', $user->id));
        }

        $orders = $query->latest()->limit(5001)->get();
        abort_if($orders->count() > 5000, 422, 'This report contains more than 5,000 orders. Narrow the date range and try again.');

        $rows = $orders->map(function (Order $order) use ($user): array {
            $items = $user->role === 'producer'
                ? $order->items->filter(fn ($item): bool => $item->product?->farm?->producer_id === $user->id)
                : $order->items;
            $subtotal = (float) $items->sum(fn ($item): float => (float) $item->subtotal);
            $deliveryFee = $order->delivery_fee_quoted_at ? (float) $order->delivery_fee : null;

            return [
                'date' => $order->created_at?->format('Y-m-d H:i:s') ?? '',
                'order_id' => $order->id,
                'customer' => $order->customer?->full_name ?? '',
                'items' => $items->map(fn ($item): string => ($item->product?->name ?? 'Product unavailable').' × '.(float) $item->quantity)->implode('; '),
                'subtotal' => $subtotal,
                'delivery_mode' => $order->delivery_mode,
                'delivery_fee' => $deliveryFee,
                'delivery_quote_accepted' => $order->delivery_fee_accepted_at ? 'Yes' : ($deliveryFee === null ? 'Not quoted' : 'Not accepted'),
                'total' => $subtotal + ($deliveryFee ?? 0),
                'payment_method' => $order->payment_method,
                'payment_status' => $order->payment_status,
                'order_status' => $order->status,
                'payment_reference' => $order->manual_payment_reference ?? '',
            ];
        })->all();

        $reportData = [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'role' => $user->role,
            'user' => $user,
        ];

        if ($format === 'pdf') {
            return $this->renderPdf(
                'exports.report',
                $reportData,
                'modern-farms-report-'.$from->format('Ymd').'-'.$to->format('Ymd').'.pdf',
            );
        }

        return $this->renderSpreadsheet($rows, $from, $to);
    }

    private function renderPdf(string $view, array $data, string $filename): Response
    {
        $dompdf = new Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function renderSpreadsheet(array $rows, Carbon $from, Carbon $to): BinaryFileResponse
    {
        $path = tempnam(storage_path('app'), 'mf-report-');
        if ($path === false) {
            throw new RuntimeException('Unable to allocate a temporary report file.');
        }

        $writer = new Writer;
        try {
            $writer->openToFile($path);
            $writer->addRow(Row::fromValues([
                'VAT not calculated. Not a tax invoice pending verified Kenyan tax categories and rates.',
            ]));
            $writer->addRow(Row::fromValues([
                'Date',
                'Order ID',
                'Customer',
                'Items',
                'Product subtotal (KES)',
                'Delivery mode',
                'Delivery fee (KES; blank until quoted)',
                'Delivery quote accepted',
                'Amount due (KES; excludes unquoted delivery)',
                'Payment method',
                'Payment status',
                'Order status',
                'M-Pesa reference',
            ]));

            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues(array_values($row)));
            }
            $writer->close();
        } catch (\Throwable $exception) {
            if (is_file($path)) {
                unlink($path);
            }

            throw $exception;
        }

        return response()->download(
            $path,
            'modern-farms-report-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        )->deleteFileAfterSend(true);
    }
}

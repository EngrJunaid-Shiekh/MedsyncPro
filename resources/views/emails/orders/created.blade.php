<x-mail::message>
# New Purchase Order: #PO-{{ $purchaseOrder->id }}

Hello {{ $purchaseOrder->supplier->name }},

We would like to place an order for the following items:

<x-mail::table>
| Medication | Quantity | Unit Price | Total |
| :--- | :--- | :--- | :--- |
@foreach ($purchaseOrder->items as $item)
| {{ $item->drug->name }} ({{ $item->drug->strength }}) | {{ $item->quantity }} | PKR {{ number_format($item->unit_cost, 2) }} | PKR {{ number_format($item->quantity * $item->unit_cost, 2) }} |
@endforeach
</x-mail::table>

**Total Order Amount: PKR {{ number_format($purchaseOrder->total_amount, 2) }}**

Please process this order and let us know the estimated delivery time.

<x-mail::panel>
### Store Details:
**MedSync PRO Pharmacy**  
123 Health Care Avenue, Medical District  
Phone: +92 300 1234567  
Email: procurement@medsync.pro
</x-mail::panel>

Thanks,<br>
MedSync PRO Team
</x-mail::message>

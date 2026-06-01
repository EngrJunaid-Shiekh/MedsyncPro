<x-mail::message>
# Order Received: #PO-{{ $purchaseOrder->id }}

Hello {{ $purchaseOrder->supplier->name }},

We are writing to confirm that we have successfully received the items from Purchase Order #PO-{{ $purchaseOrder->id }}.

Thank you for your prompt delivery and excellent service.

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

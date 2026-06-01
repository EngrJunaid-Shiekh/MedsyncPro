# MedSync PRO - Integration Guide

This document outlines the technical requirements and configuration steps for all external 3rd-party services and hardware integrated into MedSync PRO.

---

## 💳 1. Stripe (Global Card Payments)
MedSync PRO uses Stripe for processing credit and debit card transactions within the Retail POS terminal.

### Requirements:
- A verified **Stripe Account**.
- **Public Key** (`pk_test_...` or `pk_live_...`).
- **Secret Key** (`sk_test_...` or `sk_live_...`).

### Configuration (`.env`):
```env
STRIPE_KEY=your_public_key
STRIPE_SECRET=your_secret_key
```

---

## 📱 2. Meta Cloud API (WhatsApp Business)
Used for automated delivery of PDF receipts and invoices directly to customer's WhatsApp numbers.

### Requirements:
- A **Meta Developer Account**.
- A **WhatsApp Business Assets** (Phone Number ID).
- A **System User Access Token** (Permanent).

### Configuration (`.env`):
```env
WHATSAPP_API_TOKEN=your_permanent_access_token
WHATSAPP_PHONE_ID=your_phone_number_id
WHATSAPP_VERSION=v19.0
```

---

## 💸 3. EasyPaisa (Mobile Wallet)
Localized mobile wallet integration for direct consumer payments via USSD push.

### Requirements:
- **EasyPay Merchant Account**.
- **Store ID** and **Hash Key** from the EasyPay portal.

### Configuration (`.env`):
```env
EASYPAISA_STORE_ID=your_store_id
EASYPAISA_HASH_KEY=your_hash_key
```

---

## 💰 4. JazzCash (Mobile Wallet)
Alternative mobile wallet integration for localized checkout.

### Requirements:
- **JazzCash Merchant ID**.
- **Integrator Password**.

### Configuration (`.env`):
```env
JAZZCASH_MERCHANT_ID=your_merchant_id
JAZZCASH_PASSWORD=your_password
```

---

## 🏷️ 5. Barcode Scanner (Hardware)
Supports standard USB/Bluetooth barcode scanners for rapid medication lookup.

### Requirements:
- Any standard **HID-compliant** (Human Interface Device) Barcode Scanner.

### Configuration:
1. Connect the scanner to the terminal.
2. Ensure the scanner is set to **keyboard mode** (default).
3. The MedSync PRO POS automatically listens for ultra-fast serial input to trigger the "Scan Detected" logic.

---

## 🖨️ 6. Thermal Printer (Hardware)
Supports standard 80mm/58mm thermal printers with high-speed cross-platform connection logic.

### Requirements:
- Any **ESC/POS compliant** thermal printer.
- For Windows: Printer installed in **Windows Settings**.
- For Linux: Printer installed in **CUPS**.

### High-Performance Connectivity:
1. **Ultra-Fast Handshake**: Windows systems use `wmic` for sub-0.5s hardware verification before printing.
2. **Ghost-Print Prevention**: The system strictly verifies physical connectivity. No jobs are added to the spooler if the hardware is off or disconnected.
3. **Financial Transparency**: All physical receipts include detailed breakdowns of Subtotal, Tax, and **Discounts** for accurate customer billing.
4. **Zero-Config Discovery**: No manual name entry is required. The system automatically selects the OS-level default printer:
    - **Windows**: Automatic detection via `wmic`.
    - **Linux**: Automatic detection via `lpstat -d`.
4. **Intelligent Fallbacks**:
   - **Linux (Network)**: Detects IP-based printers (e.g., `192.168.1.100`).
   - **Linux (USB)**: Detects device paths (e.g., `/dev/usb/lp0`).
   - **Linux (CUPS)**: Connects to the primary printer destination defined in the CUPS matrix.

---

## 📧 7. Email (SMTP / Mailtrap)
Used for sending Purchase Orders to suppliers and Ledger Statements to B2B clients.

### Requirements:
- SMTP server credentials (e.g., Mailtrap, Gmail, or AWS SES).

### Configuration (`.env`):
```env
MAIL_MAILER=smtp
MAIL_HOST=your_host
MAIL_PORT=587
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="no-reply@medsyncpro.com"
```

---

## 🔬 8. System Integrity & Monitoring
- **Forensic Continuity**: Every critical action related to these integrations (e.g., payment confirmations, WhatsApp message dispatches) is FORENSICALLY LOGGED.
- **Wastage Governance**: Integrates with the **Wastage & Loss Module** ensuring that inventory removals are authenticated by an Admin and recorded against specific batches.

---

## 🏗️ 9. Custom UI Component Matrix
Standardized components used across all modules for data entry and selection:
- **DatePicker**: Custom `@/Components/DatePicker.vue` replacing native HTML5 date inputs. Supports smart-alignment for overflow prevention.
- **SearchableSelect**: High-fidelity dropdown replacement for all single/multiple selection points, including the new Wastage Reason and Status filters.

---
*MedSync PRO: Connected Healthcare**MedSync PRO: Connected Healthcare*
*Last Updated: February 19, 2026*

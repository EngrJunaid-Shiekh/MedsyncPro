# MedSync PRO - Technical Specification & User Manual
**Version 1.0.0 | Comprehensive Software Requirements Specification (SRS)**

MedSync PRO is a next-generation, high-performance Pharmacy & Healthcare Management System. It is engineered to bridge the gap between clinical decision-making and pharmaceutical supply chain management, providing a unified platform for clinics, community pharmacies, and large-scale wholesale distributors.

---

## 🏛️ 1. System Vision & Architecture

MedSync PRO is built on a "Healthcare First" principle. Unlike traditional POS systems, it treats every transaction as a medical event, ensuring that inventory, billing, and clinical history are always synchronized.

### Technical Foundation
- **Backend**: Laravel 11 (PHP 8.2+) using the latest architectural patterns (Service Layer, DB Transactions, Traits for logging).
- **Frontend**: Vue.js 3 with Inertia.js for a "Single Page App" feel with "Multi Page App" reliability (no laggy API delays).
- **UI Engine**: Tailwind CSS with a custom **Glassmorphic Dark Mode** optimized for low-strain use in high-contrast hospital/pharmacy environments.
- **Data Integrity**: Enforced Foreign Key Constraints and Atomic Database Transactions.

---

## 🏥 2. Clinical Care Module (Doctor's Suite)
This module allows clinicians to manage the patient lifecycle from initial walk-in to digital prescription generation.

### 2.1 Patient Master Registry
- **Comprehensive Demographic Profiles**: Tracking of name, DOB, gender, and deep medical history summaries.
- **Searchable ID Indexing**: Instant lookup by name, phone number, or system-generated ID.

### 2.2 Appointment Management
- **Status Lifecycle**: Track patients through **Scheduled** (upcoming), **Checked-In** (waiting room), **Completed** (seen), and **Cancelled**.
- **Real-time Queue**: The Dashboard displays the number of patients currently in the "Checked-In" queue for the pharmacist/doctor.

### 2.3 SOAP Clinical Encounters
Standardized clinical input for healthcare professionals:
- **S (Subjective)**: Patient symptoms and complaints.
- **O (Objective)**: Clinical observations and lab results.
- **A (Assessment)**: Diagnosis and evaluation.
- **P (Plan)**: Treatment strategy and follow-up.

### 2.4 Vitals Tracking
Persistent logging of physiological data:
- **Blood Pressure (BP)**, **Temperature**, **Pulse Rate**, and **Weight (kg)**.
- Historical vitals are indexed for long-term health monitoring.

---

## 💊 3. Inventory & Logistics Module
Advanced pharmaceutical stock management with support for industrial-scale distribution.

### 3.1 Hierarchical Multi-Unit Engine
MedSync PRO features a robust, hierarchical unit conversion system that allows pharmacies to manage stock and sales across multiple packaging levels:
- **Primary Unit (Box/Pack)**: The largest packaging level.
- **Secondary Unit (Strip)**: The intermediate packaging level.
- **Base Unit (Tablet/Vial/Unit)**: The smallest possible unit of sale and stock tracking.

> [!NOTE]
> All inventory is physically stored in the database in **Base Units**. The POS and Invoice components perform float/decimal math to represent these as Boxes or Strips.

### 3.2 Dynamic Configuration & Control
Administrators can control which units are active globally via the **System Settings > Business Rules** tab.
- **Enable Box Selling**: Shows the "Box" price and button in the POS terminal.
- **Enable Strip Selling**: Shows the "Strip" price and button in the POS terminal.
- **Enable Unit Selling**: Shows the "Base Unit" price and button in the POS terminal.

### 3.3 Storage & Bin Locations
- **Spatial Tracking**: Every medication can be assigned a specific **Bin, Shelf, or Rack location**.
- **Efficient Retrieval**: The POS shows the "Location" of an item, reducing search time for staff.

### 3.4 Batch & Expiry Guard
- **FIFO Logic**: The system automatically suggests the oldest batch (First-In, First-Out) to prevent stock expiration.
- **Expiry Dashboard**: A dedicated view showing items expiring in 30, 60, or 90 days.
- **Enterprise Wastage Workflow**: Formal "Discard" process that removes expired items from stock.
    - **Approval Gate**: All discards are logged as "Pending" and require Admin approval before inventory is adjusted.
    - **Audit Transparency**: Tracks "Rejected by" or "Approved by" states for forensic accountability.

### 3.5 Custom UI Framework
- **DatePicker**: A premium `@/Components/DatePicker.vue` component used for all date selections, featuring interactive navigation and smart overflow prevention.
- **SearchableSelect**: Unified search-as-you-type selection for all status, reason, and location filters.
- **Laptop Optimization**: Entire UI calibrated for 13-15" laptop screens with compact table layouts and space-saving spacing.

### 3.6 Intelligent Auto-Reordering
- **Custom Thresholds**: Define `reorder_level` per medication.
- **Supplier Notification**: When stock falls below the level, the system automatically drafts a Purchase Order (PO) and sends an email dispatch to the assigned supplier.

---

## 🛍️ 4. Retail POS Terminal
A high-velocity sales interface optimized for pharmacy technicians.

### 4.1 Input & Scanning
- **Barcode Scanner Support**: Native "HID" mode support. Any hardware scanner can be used to instantly add medications to the active cart.
- **Search-as-you-type**: Millisecond selection for medications by Generic, Brand, or SKU.

### 4.2 Unit Selection & Pricing
In the terminal, each product card dynamically shows buttons for available units based on configured metadata and global settings:
- **Box Price**: `Base Price` × `Primary Conversion Factor`
- **Strip Price**: `Base Price` × `Secondary Conversion Factor`
- **Unit Price**: `Base Price`

### 4.3 Multi-Gate Payment Processing
- **Cash**: Automated "Change Due" calculator and quick-cash buttons.
- **Stripe (Cards)**: Secure, end-to-end encrypted card processing with "Simulate Card" mode for testing.
- **Mobile Wallets**: Direct push notifications to **EasyPaisa** and **JazzCash** accounts.
- **Patient credit (Khata)**: Direct debit from a patient's pre-approved credit ceiling.
- **Thermal Auto-Printing**: Intelligent hardware integration that prints receipts instantly upon checkout based on user preference.

---

## 📦 5. Wholesale (B2B) & Distribution
Specialized logic for bulk B2B movements.

### 5.1 Commercial Negotiation
- **Flexible Order Terms**: Allows pharmacists to negotiate quantities and prices per bulk order on-the-fly.
- **Credit Limit Guardians**: Integrated check that blocks orders if a client has exceeded their credit limit or if their DRAP/Govt license has expired.

### 5.2 Automated B2B Reminders
- **Smart Debt Recovery**: A backend scheduler scans the database for "Net 30/60" invoices.
- **Automated Communication**: Overdue clients automatically receive a professional PDF ledger statement via email.

---

## 🔌 6. Integrated Service Technical Matrix
| Service | Scope | Required Parameters (.env) |
| :--- | :--- | :--- |
| **Meta Cloud API** | WhatsApp PDF Receipts | `WHATSAPP_PHONE_ID`, `WHATSAPP_API_TOKEN` |
| **Stripe** | Global Card Processing | `STRIPE_KEY`, `STRIPE_SECRET` |
| **EasyPaisa** | Local Mobile Wallet | `EASYPAISA_STORE_ID`, `EASYPAISA_HASH_KEY` |
| **JazzCash** | Local Mobile Wallet | `JAZZCASH_MERCHANT_ID`, `JAZZCASH_PASSWORD` |
| **SMTP / Mail** | POs & B2B Reminders | `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_HOST` |
| **Barcode (HID)** | High-speed Retail | Plug-and-Play (No config required) |

---

## 🖨️ 7. Hardware & Thermal Printing
- **Cross-Platform System Printing**: Universal integration supporting both **Windows** (via `wmic`) and **Linux/Ubuntu** (via `lpstat` and CUPS).
- **High-Speed Handshake**: Optimized Windows query logic using `wmic`, reducing connectivity verification to less than **0.5 seconds**.
- **Ghost-Print Prevention**: Hardware-first status verification that blocks jobs from entering the Windows print queue if the printer is physically disconnected or off.
- **Zero-Config Discovery**: Automatically detects the system default printer on launch. No manual setup or printer naming required in settings.
- **Dynamic Connection Matrix**: Automatically switches between `WindowsPrintConnector`, `NetworkPrintConnector` (IP-based), `FilePrintConnector` (Device paths), and `CupsPrintConnector` based on the host environment.
- **Silent & Unobtrusive UX**: Real-time feedback via professional toast notifications instead of intrusive modal alerts.

---

## ⚙️ 8. Core System Features
- **Enterprise Responsiveness**: Optimized for high-resolution pharmacy terminals, mobile tablets, and **13-15" Laptop displays** with space-saving adaptive layouts.
- **Omni-Search Engine**: Cross-module search indexing Medicines, Patients, Orders, and Invoices.
- **Precision Sale Returns**: Full support for decimal/fractional returns allowing accurate refunds and restocking for split units (e.g. 0.5 boxes).
- **Quick-Access Shortcuts**: Global keyboard listeners for lightning-fast navigation.
- **Unified Notification Center**: Real-time alerts for inventory, expiry, and payment thresholds.

---

## 👥 9. Staff & Permission Management
- **Role-Based Provisioning**: Dynamic assignment of "Admin", "Pharmacist", or custom roles.
- **Permission Categorization**: 30+ granular rights grouped into logical modules (Pharmacy, Inventory, Settings).
- **Sidebar Synchronization**: UI components and sidebar navigation items automatically hide/show based on the user's active permissions.

---

## 🔒 10. Security & Forensic Audit
- **Forensic Activity Logging**: Persistent tracking of sensitive actions (Price changes, deletions, logins) including **IP Address**, **Device/User-Agent**, and **Timestamp**.
- **Precision Monetary Auditing**: Automated value normalization for forensic logs, ensuring all financial/price audit figures are tracked to exactly two decimal places.
- **Enhanced Return Auditing**: Detailed logging of refund reasons and restocking inductions with decimal precision.

---

## 🚀 11. Operational Setup
- **Server**: `php artisan serve` & `npm run dev` for local dev.
- **Background Tasks**: Ensure `php artisan schedule:run` is configured in Cron to handle B2B reminders and Expiry alerts.
- **Global Search**: Press `/` at any time to activate the Omni-Search.

---

## 📜 12. Version History & Changelog
Starting from v1.0.0, every change and new feature is documented in real-time.

### v1.5.0 (Latest)
- **High-Speed Thermal Printing**: Optimized hardware handshake to < 0.5s via `wmic` backend refactor.
- **Zero-Config Discovery**: Automated default printer detection (Windows/Linux) without manual setup.
- **Ghost-Print Protection**: Implemented strictly hardware-aware queueing to prevent disconnected jobs from entering the spooler.
- **Decimal Return Sync**: Standardized all quantity columns to `decimal(15, 2)` to support fractional returns and restocking.
- **Staff & Permission Module**: Engineered a high-density management interface for staff access control.
- **Granular RBAC**: Implemented 30+ specific system permissions with categorization and bulk selection.
- **Sidebar Synchronization**: Integrated dynamic sidebar visibility based on user-specific permissions.
- **Enterprise Wastage Module**: Introduced a regulatory-compliant log for tracking inventory loss with automated financial impact reporting.
- **Custom DatePicker UI**: Engineered a premium `@/Components/DatePicker.vue` with interactive calendar navigation and smart alignment logic.
- **Audit Transparency Fix**: Standardized "Rejected by: [Name]" tracking to ensure clinical accountability in wastage logs.
- **Precision Discount Refinement**: Engineered real-time `amountPaid` synchronization in the checkout modal.

### v1.4.0
- **Enhanced Data Guarding**: Implemented comprehensive real-time validation feedback across all the system forms.
- **Administrative Maintenance**: Added "Clear All" forensic log capability with secure confirming states to the Audit module.
- **Premium UX Refinements**: Standardized `Loader2` interactive spinners across all Settings layers and refactored `ConfirmationModal` for high-end visual feedback.
- **Procurement Scalability**: Engineered drawer-based advanced filters and server-side pagination for Purchase Orders.

### v1.2.2
- **Cross-Platform Thermal Printing**: Engineered a universal printing bridge supporting both Windows and Linux/Ubuntu environments.
- **OS-Aware Hardware Discovery**: Implemented dynamic printer listing using `wmic` (Windows) and `lpstat` (Linux).
- **Intelligent Print Connectors**: Added support for Network (TCP), Local/USB (File), and CUPS printing protocols.

### [1.2.1] - 2026-02-09
- **Staged Filter Application**: Implemented "Apply Filters" logic for Audit Logs and optimized record fetching.
- **Laptop-First Notifications Center**: Refined the Alert Center with viewport-aware dynamic height and compact layout for 13-15" laptop screens.
- **Precision Audit Formatting**: Standardized numeric output for forensic activity logs (Monetary normalization).
- **Theme Synchronization**: Full Blue (Indigo) palette restoration across Search, Notifications, and Audit states.

### [1.2.0] - 2026-02-09
- **Multi-Unit Selling System**: Implemented hierarchical stock tracking and sales (Box, Strip, Unit).
- **Advanced POS UI**: Redesigned WhatsApp integration with "Quick Suggest" and glassmorphic aesthetics.
- **Dark Mode Refinements**: Added subtle borders to invoices and fixed high-contrast text issues in modal overlays.
- **Hardware Controls**: Unified multi-unit toggles and auto-print configurations in the Settings portal.

### [1.1.0] - 2026-02-03
- **Thermal Printing Suite**: Added Windows-native printer discovery and auto-print toggles.
- **Laptop Optimization**: Refined all major UI pages (Settings, Reports, POS) to be perfectly responsive on 13-15" laptop screens.
- **Hardware Integration**: Added support for silent 80mm receipt printing.

### [1.0.0] - 2026-01-30
- **Initial Release**: Complete Clinical, Pharmacy, Wholesale, and Security suites.
- **Documentation**: Master README (SRS), Features Guide, and Integration Matrix.

---
*MedSync PRO: Precision Medicine Management*
*Last Updated: February 19, 2026*
*Proprietary Enterprise Software v1.5.0*

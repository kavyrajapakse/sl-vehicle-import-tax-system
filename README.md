# 🚗 Sri Lanka Vehicle Import LC & Customs Tax Assessment System

A modern, high-precision web calculation and assessment engine tailored for vehicle importers, Customs House Agents (CHAs), and commercial banks in Sri Lanka. It complies with **Sri Lanka Customs Chapter 87 Tariff Schedules**, **Extraordinary Gazette No. 2421/44 (Budget 2025)**, and commercial **Letter of Credit (LC)** landed costing standards.

---

## 🌟 Key Capabilities & Features

### 1. 🔄 Automated Live Currency Sync & Gazette Feeds
* **Real-time FX Rate Synchronizer:** Fetches live market exchange rates for **JPY, USD, EUR, and GBP against LKR** with commercial bank selling spreads.
* **Customs Gazette Registry & Feed Hub:** Live gazette switcher supporting new schedule registration and active schedule toggling.

### 2. 🔍 Smart Search & Auto-Fill Vehicle Database
* **55+ Pre-loaded Sri Lanka Vehicle Models:** Covers top imported models across:
  * **Passenger Cars & Hybrids:** Aqua (2016–2024), Vezel e:HEV, Prius (5th Gen), Yaris Cross, Corolla Axio/Cross, C-HR, Harrier, Civic e:HEV, Swift.
  * **SUVs & Luxury 4WDs:** Land Cruiser Prado (GDJ150W / All-New Prado 250), RAV4, CR-V, Mazda CX-5, Mercedes C200, BMW 320i.
  * **Public Transport & Buses (HS 8702):** Toyota Coaster 29-Seater Bus, Isuzu Journey Bus, HiAce Commuter 14-Seater High-Roof.
  * **Commercial Lorries & Trucks (HS 8704):** Isuzu Elf 2-3 Ton Tipper, Mitsubishi Fuso Canter 4-Ton, Hino 500 Heavy Truck, TownAce Cargo Van, Suzuki Carry.
  * **Pickups & Double Cabs:** Toyota Hilux Revo / GR-Sport 4x4 Double Cab.
  * **Electric Vehicles (BEVs):** BYD Atto 3, Dolphin, Seal, MG ZS EV, Tesla Model 3.
  * **Three-Wheelers & Scooters:** Bajaj RE 4-Stroke, TVS King Deluxe, PCX 160.
* **Instant Auto-Fill:** One click auto-populates make, model, chassis code, year, HS classification, displacement/power, floor benchmarks, and typical CIF.

### 3. 📉 Dynamic Vehicle Age Depreciation & Compliance
* **Customs Age Depreciation Multipliers:** Changing the **Mfg. Year** dynamically adjusts the estimated CIF and Customs floor valuation benchmarks.
* **Import & Export Control Act Compliance:** Automatically flags vehicles exceeding the **3-Year Passenger** or **5-Year Commercial** age limits with warning badges.

### 4. 🛡️ 3-Case Statutory Customs Valuation Matrix
* 🟢 **Case A (Fair Valuation):** Declared CIF is within standard benchmarks; statutory taxes computed on invoice value.
* 🔴 **Case B (Under-Valuation / Floor Uplift):** Declared invoice CIF is below the Customs Floor Benchmark; automatically enforces **Customs Floor Uplift Penalty** to compute Box 47 taxes.
* 🔵 **Case C (Premium Spec):** Declared invoice CIF exceeds the ceiling benchmark; taxes assessed on the higher declared value.

### 5. 📋 Dual Statutory Tax Calculation Standards
* **Standard 1: Official Port CUSDEC (ASYCUDA):** Computes exact ASYCUDA Box 47 codes (`CID`, `SUR`, `XID`, `PAL`, `VAT`, `SSCL`, `LXT`, `VEL`, `COM`).
* **Standard 2: Commercial Compounded Quotation:** Computes landed commercial quotation format with compounding bases.

### 6. 📄 Legal-Compliant Printable Simulation Sheet
* Printable **"SRI LANKA CUSTOMS - MOTOR VEHICLE TAX ASSESSMENT (Drafted Simulation)"** costing sheet.
* Includes exact Sri Lanka Standard Time (`Asia/Colombo`), declared LC currency values, and protective legal disclaimers.

---

## 🚀 Quick Start & Deployment (XAMPP / Localhost)

### 1. Requirements
* PHP 8.0 or higher
* Apache Web Server (e.g. XAMPP, WAMP, or standalone Apache)

### 2. Setup Instructions
1. Place the project folder in your local web root:
   ```text
   C:\xampp\htdocs\taxSystem\
   ```
2. Start the **Apache** service in the XAMPP Control Panel.
3. Open your browser and navigate to:
   ```text
   http://localhost/taxSystem/
   ```

---

## 🧪 Running Automated System Tests

The project includes built-in automated test suites verifying all 55 vehicle models, multi-currency conversions, valuation matrices, and statutory calculation formulas.

### Method A: Browser Test Runner (One-Click / Zero Setup) ⭐
Open in any web browser:
```text
http://localhost/taxSystem/tests/run_tests.php
```

### Method B: Command Line (CLI)
Open a terminal in the project directory and run:
```bash
php tests/test_full_suite.php
```

---

## 📁 Project Architecture

```text
taxSystem/
├── api/
│   ├── calculate.php          # Core reactive calculation endpoint
│   ├── gazettes.php           # Gazette schedule manager API
│   ├── save_assessment.php    # Assessment history save endpoint
│   ├── search_vehicles.php    # Real-time fuzzy vehicle search API
│   └── sync_rates.php         # Live FX exchange rate synchronizer API
├── assets/
│   ├── css/
│   │   └── style.css          # Modern FinTech / SaaS styling (Plus Jakarta Sans)
│   └── js/
│       └── calculator.js      # Frontend reactive state engine & iziToast notifications
├── config/
│   ├── db.php                 # Flat JSON database persistence & Asia/Colombo timezone
│   ├── tariffs.json           # Master Chapter 87 Gazette schedules & tax rates
│   └── vehicles.json          # 55+ Pre-loaded vehicle database catalog
├── src/
│   ├── CurrencyEngine.php     # Live FX market feed fetcher & mid-rate calculator
│   ├── GazetteEngine.php      # Customs Gazette registry manager
│   ├── LCEngine.php           # Post-LC banking, wharfage & logistics landed cost engine
│   ├── TaxEngine.php          # ASYCUDA Box 47 statutory tax calculation engine
│   └── ValuationEngine.php    # 85% Appraised rule & 3-case floor matrix engine
├── tests/
│   ├── run_tests.php          # Interactive web-based test runner
│   ├── test_full_suite.php    # End-to-end PHPUnit-style test suite (15 test suites)
│   └── test_api_endpoints.php # Deep endpoint sanity test suite
├── history.php                # Assessment history & previous calculations log
├── index.php                  # Main modernized vehicle calculation dashboard
├── print_cusdec.php           # Printable CUSDEC Box 47 Drafted Simulation sheet
├── settings.php               # Gazette registry & exchange rate configuration
└── README.md                  # Project documentation & user guide
```

---

## ⚖️ Disclaimer
This system is an analytical costing simulation and estimation tool designed for commercial Letter of Credit (LC) planning, landed cost estimation, and Customs House Agent operations. Official tax assessments and clearances are subject to physical verification and final determination by Sri Lanka Customs at the port of entry.

/**
 * assets/js/calculator.js
 * Real-time reactive calculation with 3-Case Valuation Status (Case A, B, C) and Partial LC management.
 */

let currentAssessmentData = null;
let selectedVehicleData = null;

document.addEventListener('DOMContentLoaded', () => {
  initEventListeners();
  performCalculation();
});

function initEventListeners() {
  // Mode switch (Direct CIF vs Full Valuation)
  const modeRadios = document.querySelectorAll('input[name="calc_mode_radio"]');
  modeRadios.forEach(radio => {
    radio.addEventListener('change', (e) => {
      const mode = e.target.value;
      document.getElementById('calc_mode').value = mode;
      if (mode === 'direct_cif') {
        document.getElementById('direct_cif_panel').classList.remove('d-none');
        document.getElementById('full_valuation_panel').classList.add('d-none');
      } else {
        document.getElementById('direct_cif_panel').classList.add('d-none');
        document.getElementById('full_valuation_panel').classList.remove('d-none');
      }
      performCalculation();
    });
  });

  // Formula Mode switch (Official CUSDEC vs Commercial Compound)
  const formulaRadios = document.querySelectorAll('input[name="formula_mode_radio"]');
  formulaRadios.forEach(radio => {
    radio.addEventListener('change', (e) => {
      document.getElementById('formula_mode').value = e.target.value;
      performCalculation();
    });
  });

  // Partial LC Switch
  const partialLcCheck = document.getElementById('is_partial_lc');
  if (partialLcCheck) {
    partialLcCheck.addEventListener('change', (e) => {
      const isChecked = e.target.checked;
      const partialPanel = document.getElementById('partial_lc_inputs');
      const outsideRow = document.getElementById('row_outside_balance');
      if (isChecked) {
        partialPanel.classList.remove('d-none');
        if (outsideRow) outsideRow.classList.remove('d-none');
      } else {
        partialPanel.classList.add('d-none');
        if (outsideRow) outsideRow.classList.add('d-none');
        document.getElementById('outside_balance_foreign').value = '0';
      }
      performCalculation();
    });
  }

  // Currency select update
  const currSelect = document.getElementById('currency');
  if (currSelect) {
    currSelect.addEventListener('change', (e) => {
      const outLabel = document.getElementById('outside_currency_label');
      if (outLabel) outLabel.textContent = e.target.value;
      performCalculation();
    });
  }

  // Live Vehicle Database Search & Auto-Fill
  const searchInput = document.getElementById('vehicle_search_input');
  const resultsContainer = document.getElementById('vehicle_search_results');
  const clearSearchBtn = document.getElementById('btn_clear_vehicle_search');

  if (searchInput && resultsContainer) {
    searchInput.addEventListener('input', debounce(async (e) => {
      const q = e.target.value.trim();
      if (q.length === 0) {
        resultsContainer.classList.add('d-none');
        resultsContainer.innerHTML = '';
        return;
      }

      try {
        const res = await fetch(`api/search_vehicles.php?q=${encodeURIComponent(q)}`);
        const json = await res.json();
        if (json.status === 'success' && json.data.length > 0) {
          renderSearchResults(json.data);
        } else {
          resultsContainer.innerHTML = `
            <div class="list-group-item text-muted py-3 text-center">
              <i class="bi bi-info-circle me-1"></i> No matching vehicles found. You can enter details manually below.
            </div>
          `;
          resultsContainer.classList.remove('d-none');
        }
      } catch (err) {
        console.error('Search error:', err);
      }
    }, 200));

    // Focus / click to show top suggestions
    searchInput.addEventListener('focus', async () => {
      if (searchInput.value.trim().length === 0) {
        const res = await fetch('api/search_vehicles.php');
        const json = await res.json();
        if (json.status === 'success') {
          renderSearchResults(json.data);
        }
      }
    });

    // Hide search when clicking outside
    document.addEventListener('click', (e) => {
      if (!searchInput.contains(e.target) && !resultsContainer.contains(e.target)) {
        resultsContainer.classList.add('d-none');
      }
    });

    if (clearSearchBtn) {
      clearSearchBtn.addEventListener('click', () => {
        selectedVehicleData = null;
        searchInput.value = '';
        resultsContainer.classList.add('d-none');
        document.getElementById('vehicle_name').value = '';
        document.getElementById('chassis_no').value = '';
        document.getElementById('cif_lkr').value = '';
        document.getElementById('website_price').value = '';
        document.getElementById('min_floor_cif_lkr').value = '';
        document.getElementById('max_threshold_cif_lkr').value = '';
        renderEmptyState();
      });
    }
  }

  // Category change (update CC vs kW unit)
  const catSelect = document.getElementById('category_id');
  if (catSelect) {
    catSelect.addEventListener('change', (e) => {
      updateUnitLabels(e.target.value);
      performCalculation();
    });
  }

  // Year Select change (adjusts age depreciation and re-evaluates valuation)
  const yearSelect = document.getElementById('manufacture_year');
  if (yearSelect) {
    yearSelect.addEventListener('change', (e) => {
      const selectedYear = parseInt(e.target.value) || 2024;

      // Update vehicle name and search input year if they contain a year pattern like (2024)
      const nameInput = document.getElementById('vehicle_name');
      if (nameInput && nameInput.value) {
        if (/\(\d{4}(?:-\d{4})?\)/.test(nameInput.value)) {
          nameInput.value = nameInput.value.replace(/\(\d{4}(?:-\d{4})?\)/, `(${selectedYear})`);
        }
      }
      const searchInput = document.getElementById('vehicle_search_input');
      if (searchInput && searchInput.value) {
        if (/\(\d{4}(?:-\d{4})?\)/.test(searchInput.value)) {
          searchInput.value = searchInput.value.replace(/\(\d{4}(?:-\d{4})?\)/, `(${selectedYear})`);
        }
      }

      if (selectedVehicleData) {
        const baseYear = selectedVehicleData.mfg_year || 2024;
        const yearDiff = selectedYear - baseYear;
        // Age depreciation factor: each older year adjusts value by ~8%
        const multiplier = Math.max(0.40, Math.min(1.25, 1 + (yearDiff * 0.08)));

        const minFloorInput = document.getElementById('min_floor_cif_lkr');
        if (minFloorInput && selectedVehicleData.min_valuation_cif_lkr) {
          minFloorInput.value = Math.round(selectedVehicleData.min_valuation_cif_lkr * multiplier);
        }

        const maxThreshInput = document.getElementById('max_threshold_cif_lkr');
        if (maxThreshInput && selectedVehicleData.max_valuation_cif_lkr) {
          maxThreshInput.value = Math.round(selectedVehicleData.max_valuation_cif_lkr * multiplier);
        }

        const cifInput = document.getElementById('cif_lkr');
        if (cifInput) {
          const directCurr = document.getElementById('direct_cif_currency')?.value || 'JPY';
          if (directCurr === 'JPY') {
            cifInput.value = Math.round((selectedVehicleData.typical_website_jpy || 0) * multiplier);
          } else {
            cifInput.value = Math.round((selectedVehicleData.typical_cif_lkr || 0) * multiplier);
          }
        }

        const websiteInput = document.getElementById('website_price');
        if (websiteInput && selectedVehicleData.typical_website_jpy) {
          websiteInput.value = Math.round(selectedVehicleData.typical_website_jpy * multiplier);
        }
      }
      performCalculation();
    });
  }

  // Form input listeners for instant live calculation
  const liveInputs = document.querySelectorAll('.live-calc-input');
  liveInputs.forEach(input => {
    input.addEventListener('input', debounce(() => performCalculation(), 250));
    input.addEventListener('change', () => performCalculation());
  });

  // Quick Sync Live Rates Button in Navbar
  const quickSyncBtn = document.getElementById('btn_quick_sync_rates');
  if (quickSyncBtn) {
    quickSyncBtn.addEventListener('click', async () => {
      quickSyncBtn.disabled = true;
      quickSyncBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Syncing...';
      try {
        const res = await fetch('api/sync_rates.php');
        const json = await res.json();
        if (json.status === 'success') {
          const rates = json.data.rates;
          const tickerJpy = document.getElementById('ticker_jpy');
          const tickerUsd = document.getElementById('ticker_usd');
          const tickerEur = document.getElementById('ticker_eur');
          const tickerSynced = document.getElementById('ticker_synced_at');

          if (tickerJpy) tickerJpy.textContent = rates.JPY_TO_LKR_CUSTOMS.toFixed(4);
          if (tickerUsd) tickerUsd.textContent = rates.USD_TO_LKR_CUSTOMS.toFixed(2);
          if (tickerEur) tickerEur.textContent = rates.EUR_TO_LKR_CUSTOMS.toFixed(2);
          if (tickerSynced) tickerSynced.textContent = json.data.synced_at;

          // Update form input exchange rates
          const customsRateInput = document.getElementById('customs_exchange_rate');
          const bankRateInput = document.getElementById('bank_exchange_rate');
          if (customsRateInput) customsRateInput.value = rates.JPY_TO_LKR_CUSTOMS;
          if (bankRateInput) bankRateInput.value = rates.JPY_TO_LKR_BANK;

          performCalculation();
          if (window.iziToast) {
            iziToast.success({
              title: 'Live FX Rates Synced',
              message: `1 JPY = Rs. ${rates.JPY_TO_LKR_CUSTOMS.toFixed(4)} | 1 USD = Rs. ${rates.USD_TO_LKR_CUSTOMS.toFixed(2)}`,
              position: 'topRight',
              timeout: 4500,
              transitionIn: 'fadeInDown',
              progressBar: true,
              icon: 'bi bi-currency-exchange'
            });
          }
        } else {
          if (window.iziToast) {
            iziToast.error({
              title: 'Sync Failed',
              message: json.message || 'Unable to update live rates.',
              position: 'topRight'
            });
          }
        }
      } catch (err) {
        if (window.iziToast) {
          iziToast.error({
            title: 'Connection Error',
            message: 'Failed to connect to live currency API.',
            position: 'topRight'
          });
        }
      } finally {
        quickSyncBtn.disabled = false;
        quickSyncBtn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Sync Live Rates';
      }
    });
  }

  // Direct CIF Currency change listener
  const directCurrSelect = document.getElementById('direct_cif_currency');
  if (directCurrSelect) {
    directCurrSelect.addEventListener('change', (e) => {
      const curr = e.target.value;
      const symMap = { 'JPY': '¥', 'USD': '$', 'EUR': '€', 'GBP': '£', 'LKR': 'Rs.' };
      const symEl = document.getElementById('direct_cif_symbol');
      if (symEl) symEl.textContent = symMap[curr] || 'Rs.';

      const badge = document.getElementById('direct_cif_rate_badge');
      const jpyRate = parseFloat(document.getElementById('ticker_jpy')?.textContent) || 2.1204;
      const usdRate = parseFloat(document.getElementById('ticker_usd')?.textContent) || 304.50;
      const eurRate = parseFloat(document.getElementById('ticker_eur')?.textContent) || 332.80;

      if (badge) {
        if (curr === 'JPY') badge.textContent = `1 JPY = Rs. ${jpyRate.toFixed(4)}`;
        else if (curr === 'USD') badge.textContent = `1 USD = Rs. ${usdRate.toFixed(2)}`;
        else if (curr === 'EUR') badge.textContent = `1 EUR = Rs. ${eurRate.toFixed(2)}`;
        else if (curr === 'GBP') badge.textContent = `1 GBP = Rs. 395.20`;
        else badge.textContent = `Direct LKR Base`;
      }
      performCalculation();
    });
  }

  // Save button
  const saveBtn = document.getElementById('save_assessment_btn');
  if (saveBtn) {
    saveBtn.addEventListener('click', saveCurrentAssessment);
  }

  // Print button
  const printBtn = document.getElementById('print_cusdec_btn');
  if (printBtn) {
    printBtn.addEventListener('click', () => {
      if (currentAssessmentData) {
        window.open('print_cusdec.php?data=' + encodeURIComponent(JSON.stringify(currentAssessmentData)), '_blank');
      } else {
        window.print();
      }
    });
  }
}

function renderSearchResults(vehicles) {
  const resultsContainer = document.getElementById('vehicle_search_results');
  if (!resultsContainer) return;

  resultsContainer.innerHTML = '';
  vehicles.forEach(v => {
    const item = document.createElement('a');
    item.href = '#';
    item.className = 'list-group-item list-group-item-action py-2 px-3 border-start-0 border-end-0';
    item.innerHTML = `
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <strong class="text-dark">${v.name}</strong>
          <span class="badge bg-light text-primary border ms-1">${v.chassis_code}</span>
          <div class="small text-muted">${v.description || ''}</div>
        </div>
        <div class="text-end">
          <span class="badge bg-success">Ref CIF: Rs. ${formatMoney(v.typical_cif_lkr)}</span>
          <div class="small text-muted">${v.fuel_type.toUpperCase()} | ${v.mfg_year}</div>
        </div>
      </div>
    `;

    item.addEventListener('click', (e) => {
      e.preventDefault();
      autoFillVehicle(v);
      resultsContainer.classList.add('d-none');
    });

    resultsContainer.appendChild(item);
  });

  resultsContainer.classList.remove('d-none');
}

function autoFillVehicle(v) {
  selectedVehicleData = v;
  const searchInput = document.getElementById('vehicle_search_input');
  if (searchInput) searchInput.value = `${v.name} (${v.chassis_code})`;

  document.getElementById('vehicle_name').value = v.name;
  document.getElementById('chassis_no').value = v.chassis_code;
  document.getElementById('category_id').value = v.category_id;
  updateUnitLabels(v.category_id);

  // Mfg Year
  const yearSelect = document.getElementById('manufacture_year');
  if (yearSelect && v.mfg_year) {
    yearSelect.value = v.mfg_year.toString();
  }

  // Capacity
  if (v.category_id === 'electric_bev') {
    document.getElementById('capacity').value = v.motor_kw;
  } else {
    document.getElementById('capacity').value = v.engine_cc;
  }

  // Min-Max floor thresholds
  const minFloorInput = document.getElementById('min_floor_cif_lkr');
  if (minFloorInput) minFloorInput.value = v.min_valuation_cif_lkr || 0;

  const maxThreshInput = document.getElementById('max_threshold_cif_lkr');
  if (maxThreshInput) maxThreshInput.value = v.max_valuation_cif_lkr || 0;

  // Typical CIF or Foreign website price
  const cifInput = document.getElementById('cif_lkr');
  if (cifInput) {
    const directCurr = document.getElementById('direct_cif_currency')?.value || 'JPY';
    if (directCurr === 'JPY') {
      cifInput.value = v.typical_website_jpy || 0;
    } else {
      cifInput.value = v.typical_cif_lkr || 0;
    }
  }

  const websiteInput = document.getElementById('website_price');
  if (websiteInput) websiteInput.value = v.typical_website_jpy || 0;

  performCalculation();
}

function updateUnitLabels(categoryId) {
  const isEv = (categoryId === 'electric_bev' || categoryId === 'three_wheeler_electric');
  const isBus = (categoryId === 'commercial_bus_15_29' || categoryId === 'commercial_bus_30_plus');
  const isUnit = (categoryId && (categoryId.includes('commercial_') || categoryId === 'three_wheeler_passenger') && !isBus && !isEv);

  const unitLabel = document.getElementById('capacity_unit_label');
  const capHelp = document.getElementById('capacity_help');

  if (isEv) {
    if (unitLabel) unitLabel.textContent = 'kW';
    if (capHelp) capHelp.textContent = 'Motor Output (kW)';
  } else if (isBus) {
    if (unitLabel) unitLabel.textContent = 'Seats';
    if (capHelp) capHelp.textContent = 'Passenger Seating Capacity';
  } else if (isUnit) {
    if (unitLabel) unitLabel.textContent = 'Units';
    if (capHelp) capHelp.textContent = 'Quantity (Vehicle Units)';
  } else {
    if (unitLabel) unitLabel.textContent = 'cc';
    if (capHelp) capHelp.textContent = 'Engine Displacement (cc)';
  }
}

function applyPreset(presetId) {
  const preset = window.VEHICLE_PRESETS?.find(p => p.id === presetId);
  if (!preset) return;

  document.getElementById('vehicle_name').value = preset.name;
  document.getElementById('chassis_no').value = preset.chassis_code;
  document.getElementById('category_id').value = preset.category_id;
  updateUnitLabels(preset.category_id);

  // Mfg Year
  const yearSelect = document.getElementById('manufacture_year');
  if (yearSelect && preset.mfg_year) {
    yearSelect.value = preset.mfg_year.toString();
  } else if (yearSelect) {
    if (preset.id.includes('2016')) {
      yearSelect.value = '2016';
    } else {
      yearSelect.value = '2024';
    }
  }

  // Min-Max thresholds
  const minFloorInput = document.getElementById('min_floor_cif_lkr');
  if (minFloorInput) minFloorInput.value = preset.min_valuation_cif_lkr || 0;

  const maxThreshInput = document.getElementById('max_threshold_cif_lkr');
  if (maxThreshInput) maxThreshInput.value = preset.max_valuation_cif_lkr || 0;

  // Typical values
  const cifInput = document.getElementById('cif_lkr');
  if (cifInput) cifInput.value = preset.typical_cif_lkr;

  const websiteInput = document.getElementById('website_price');
  if (websiteInput) websiteInput.value = preset.typical_website_jpy;

  performCalculation();
}

async function performCalculation() {
  const calcMode = document.getElementById('calc_mode')?.value || 'direct_cif';
  const formulaMode = document.getElementById('formula_mode')?.value || 'official_cusdec';
  const categoryId = document.getElementById('category_id')?.value || 'hybrid_petrol';
  const capacity = parseFloat(document.getElementById('capacity')?.value) || 0;
  const vehicleName = document.getElementById('vehicle_name')?.value || 'Vehicle';
  const chassisNo = document.getElementById('chassis_no')?.value || '';

  const isPartialLC = document.getElementById('is_partial_lc')?.checked || false;
  const outsideBalanceForeign = parseFloat(document.getElementById('outside_balance_foreign')?.value) || 0;

  const directCifCurrency = document.getElementById('direct_cif_currency')?.value || 'JPY';
  const directCifAmount = parseFloat(document.getElementById('cif_lkr')?.value) || 0;
  const websitePrice = parseFloat(document.getElementById('website_price')?.value) || 0;

  if (calcMode === 'direct_cif' && directCifAmount <= 0) {
    renderEmptyState();
    return;
  }
  if (calcMode === 'full_valuation' && websitePrice <= 0) {
    renderEmptyState();
    return;
  }

  const payload = {
    calc_mode: calcMode,
    formula_mode: formulaMode,
    category_id: categoryId,
    capacity: capacity,
    vehicle_name: vehicleName || 'Custom Vehicle',
    chassis_no: chassisNo || '-',
    direct_cif_currency: directCifCurrency,
    direct_cif_amount: directCifAmount,
    min_floor_cif_lkr: parseFloat(document.getElementById('min_floor_cif_lkr')?.value) || 0,
    max_threshold_cif_lkr: parseFloat(document.getElementById('max_threshold_cif_lkr')?.value) || 0,
    is_partial_lc: isPartialLC,
    outside_balance_foreign: outsideBalanceForeign,
    cif_lkr: directCifAmount,
    website_price: websitePrice,
    currency: document.getElementById('currency')?.value || 'JPY',
    is_used: document.getElementById('is_used')?.value === 'true',
    freight_usd: parseFloat(document.getElementById('freight_usd')?.value) || 0,
    insurance_usd: parseFloat(document.getElementById('insurance_usd')?.value) || 0,
    customs_exchange_rate: parseFloat(document.getElementById('customs_exchange_rate')?.value) || 0,
    bank_exchange_rate: parseFloat(document.getElementById('bank_exchange_rate')?.value) || 0
  };

  try {
    const res = await fetch('api/calculate.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const result = await res.json();
    if (result.status === 'success') {
      currentAssessmentData = result.data;
      renderCalculationResults(result.data);
    }
  } catch (err) {
    console.error('Calculation error:', err);
  }
}

function renderEmptyState() {
  currentAssessmentData = null;
  document.getElementById('kpi_cif_lkr').textContent = 'Rs. 0';
  document.getElementById('kpi_customs_tax').textContent = 'Rs. 0';
  document.getElementById('kpi_landed_cost').textContent = 'Rs. 0';
  document.getElementById('kpi_tax_ratio').textContent = '0% of CIF';
  document.getElementById('kpi_case_badge').innerHTML = `<span class="badge bg-light text-muted border">Awaiting Input</span>`;

  const heroTax = document.getElementById('hero_total_tax');
  const heroLanded = document.getElementById('hero_total_landed');
  if (heroTax) heroTax.textContent = 'Rs. 0';
  if (heroLanded) heroLanded.textContent = 'Rs. 0';

  const banner = document.getElementById('valuation_alert_banner');
  if (banner) banner.classList.add('d-none');
  const ageBanner = document.getElementById('age_alert_banner');
  if (ageBanner) ageBanner.classList.add('d-none');

  const tableBody = document.getElementById('cusdec_table_body');
  if (tableBody) {
    tableBody.innerHTML = `
      <tr>
        <td colspan="5" class="text-center py-4 text-muted">
          <i class="bi bi-arrow-left-circle me-1"></i> Enter CIF value or search a vehicle on the left to view Box 47 taxes.
        </td>
      </tr>
    `;
  }
  document.getElementById('cusdec_total_amount').textContent = 'Rs. 0';
  document.getElementById('cusdec_gazette_info').textContent = 'BUDGET 2025';

  document.getElementById('lc_val_principal').textContent = 'Rs. 0';
  document.getElementById('lc_val_bank_fees').textContent = 'Rs. 0';
  document.getElementById('lc_val_customs_tax').textContent = 'Rs. 0';
  document.getElementById('lc_val_port_clearing').textContent = 'Rs. 0';
  document.getElementById('lc_val_total_landed').textContent = 'Rs. 0';

  const barPrincipal = document.getElementById('bar_principal');
  const barTax = document.getElementById('bar_tax');
  const barLogistics = document.getElementById('bar_logistics');
  if (barPrincipal) barPrincipal.style.width = '0%';
  if (barTax) barTax.style.width = '0%';
  if (barLogistics) barLogistics.style.width = '0%';
}

function renderCalculationResults(data) {
  const { taxes, landed_cost, valuation, vehicle_name, chassis_no, formula_mode } = data;

  const declaredCif = valuation.declared_cif_lkr || taxes.cif_lkr;
  const minFloor = valuation.min_floor_cif_lkr || 0;
  const maxCeiling = valuation.max_threshold_cif_lkr || 0;

  // 1. Evaluate 3 Valuation Cases
  const banner = document.getElementById('valuation_alert_banner');
  const alertIcon = document.getElementById('valuation_alert_icon');
  const alertTitle = document.getElementById('valuation_alert_title');
  const alertText = document.getElementById('valuation_alert_text');
  const caseBadge = document.getElementById('kpi_case_badge');

  if (minFloor > 0 && declaredCif < minFloor) {
    // 🔴 CASE B: Under-Valuation (Below Min)
    if (banner) {
      banner.className = 'alert alert-danger border-danger mb-4 shadow-sm rounded-3';
      banner.classList.remove('d-none');
    }
    if (alertIcon) alertIcon.className = 'bi bi-shield-slash-fill fs-4 me-3 text-danger';
    if (alertTitle) alertTitle.textContent = 'Case B: Under-Valuation / Floor Uplift Enforced';
    if (alertText) {
      alertText.innerHTML = `Declared CIF (<strong>Rs. ${formatMoney(declaredCif)}</strong>) is below the Customs Floor (<strong>Rs. ${formatMoney(minFloor)}</strong>). Sri Lanka Customs will automatically enforce an <strong>Uplift Penalty</strong> and assess Box 47 taxes based on the Floor Assessment of <strong>Rs. ${formatMoney(taxes.cif_lkr)}</strong>.`;
    }
    if (caseBadge) caseBadge.innerHTML = `<span class="badge bg-danger text-white">🔴 Case B: Under-Valuation (Floor Uplift)</span>`;
  } else if (maxCeiling > 0 && declaredCif > maxCeiling) {
    // 🔵 CASE C: Premium Valuation (Above Max)
    if (banner) {
      banner.className = 'alert alert-info border-info mb-4 shadow-sm rounded-3';
      banner.classList.remove('d-none');
    }
    if (alertIcon) alertIcon.className = 'bi bi-award-fill fs-4 me-3 text-primary';
    if (alertTitle) alertTitle.textContent = 'Case C: Premium / High-Spec Valuation Accepted';
    if (alertText) {
      alertText.innerHTML = `Declared invoice CIF (<strong>Rs. ${formatMoney(declaredCif)}</strong>) exceeds the standard ceiling (<strong>Rs. ${formatMoney(maxCeiling)}</strong>) due to premium options/trims. Customs will assess taxes on the higher declared amount.`;
    }
    if (caseBadge) caseBadge.innerHTML = `<span class="badge bg-primary text-white">🔵 Case C: Premium Valuation</span>`;
  } else {
    // 🟢 CASE A: Fair Valuation (Within Range)
    if (banner) banner.classList.add('d-none');
    if (caseBadge) caseBadge.innerHTML = `<span class="badge bg-success text-white">🟢 Case A: Fair Valuation (Within Range)</span>`;
  }

  // 1b. Evaluate Vehicle Age Compliance (2-3 Yrs Passenger / 5 Yrs Commercial)
  const mfgYear = parseInt(document.getElementById('manufacture_year')?.value) || 2024;
  const currentYear = new Date().getFullYear();
  const vehicleAge = currentYear - mfgYear;
  const isCommercial = (data.category_id && (data.category_id.includes('commercial') || data.category_id.includes('bus') || data.category_id.includes('truck')));
  const maxAllowedAge = isCommercial ? 5 : 3;

  const ageBanner = document.getElementById('age_alert_banner');
  const ageAlertText = document.getElementById('age_alert_text');
  const kpiAgeStatus = document.getElementById('kpi_age_status');
  const kpiAgeText = document.getElementById('kpi_age_text');

  if (vehicleAge > maxAllowedAge) {
    if (ageBanner) ageBanner.classList.remove('d-none');
    if (ageAlertText) {
      ageAlertText.innerHTML = `This vehicle (Year ${mfgYear}, Age: <strong>${vehicleAge} Years</strong>) exceeds the general commercial limit of <strong>${maxAllowedAge} Years</strong> under the Import and Export (Control) Act. <strong>Special Ministerial License / Remittance Exemption Permit required</strong> to clear this vehicle at port.`;
    }
    if (kpiAgeStatus) kpiAgeStatus.innerHTML = `<span class="badge bg-warning text-dark py-1.5 px-3 rounded-pill">⚠️ Age Limit Exceeded (${vehicleAge} Yrs)</span>`;
    if (kpiAgeText) kpiAgeText.textContent = `Special Permit / Exemption Required`;
  } else {
    if (ageBanner) ageBanner.classList.add('d-none');
    if (kpiAgeStatus) kpiAgeStatus.innerHTML = `<span class="badge bg-success text-white py-1.5 px-3 rounded-pill">🟢 Commercial Import Eligible</span>`;
    if (kpiAgeText) kpiAgeText.textContent = `Within ${maxAllowedAge}-Year Legal Limit (Age: ${vehicleAge} Yrs)`;
  }

  // 2. KPI Badges & Direct CIF conversion label
  const directConvertedLabel = document.getElementById('direct_cif_lkr_converted');
  if (directConvertedLabel) {
    directConvertedLabel.textContent = 'Rs. ' + formatMoney(valuation.declared_cif_lkr || taxes.cif_lkr) + ' LKR';
  }

  document.getElementById('kpi_cif_lkr').textContent = 'Rs. ' + formatMoney(taxes.cif_lkr);
  document.getElementById('kpi_customs_tax').textContent = 'Rs. ' + formatMoney(taxes.total_customs_tax);
  document.getElementById('kpi_landed_cost').textContent = 'Rs. ' + formatMoney(landed_cost.total_landed_cost);
  document.getElementById('kpi_tax_ratio').textContent = ((taxes.total_customs_tax / (taxes.cif_lkr || 1)) * 100).toFixed(1) + '% of CIF';

  // Hero Summary Card
  const heroTax = document.getElementById('hero_total_tax');
  const heroLanded = document.getElementById('hero_total_landed');
  if (heroTax) heroTax.textContent = 'Rs. ' + formatMoney(taxes.total_customs_tax);
  if (heroLanded) heroLanded.textContent = 'Rs. ' + formatMoney(landed_cost.total_landed_cost);

  // 3. CUSDEC Box 47 Table
  const tableBody = document.getElementById('cusdec_table_body');
  if (tableBody) {
    tableBody.innerHTML = '';
    const taxList = ['CID', 'SUR', 'XID', 'PAL', 'VAT', 'SSL', 'LXT', 'VEL', 'COM'];
    
    taxList.forEach(key => {
      const item = taxes.taxes[key];
      if (!item) return;
      if (item.amount <= 0 && key === 'LXT') return;

      const row = document.createElement('tr');
      row.innerHTML = `
        <td class="fw-bold">${item.code}</td>
        <td class="text-end">${typeof item.tax_base === 'number' ? formatNumber(item.tax_base) : item.tax_base}</td>
        <td class="text-center">${item.rate_str}</td>
        <td class="text-end fw-bold">${formatMoney(item.amount)}</td>
        <td class="text-center">1</td>
      `;
      tableBody.appendChild(row);
    });

    document.getElementById('cusdec_total_amount').textContent = 'Rs. ' + formatMoney(taxes.total_customs_tax);
    const modeLabel = (formula_mode === 'commercial_compound') ? 'COMMERCIAL QUOTATION' : 'ASYCUDA STANDARD';
    document.getElementById('cusdec_gazette_info').textContent = `[${modeLabel}] 2026 TARIFF GUIDE | HS: ${taxes.tariff_info.hs_code}`;
  }

  // 4. LC Landed Cost Breakdown Table
  const lcTable = document.getElementById('lc_breakdown_table');
  if (lcTable) {
    document.getElementById('lc_val_principal').textContent = 'Rs. ' + formatMoney(landed_cost.lc_principal_lkr);

    const outsideRow = document.getElementById('row_outside_balance');
    const outsideVal = document.getElementById('lc_val_outside_balance');
    if (landed_cost.is_partial_lc && landed_cost.outside_balance_lkr > 0) {
      if (outsideRow) outsideRow.classList.remove('d-none');
      if (outsideVal) outsideVal.textContent = 'Rs. ' + formatMoney(landed_cost.outside_balance_lkr);
    } else {
      if (outsideRow) outsideRow.classList.add('d-none');
    }

    document.getElementById('lc_val_bank_fees').textContent = 'Rs. ' + formatMoney(landed_cost.bank_charges.total_bank_fees);
    document.getElementById('lc_val_customs_tax').textContent = 'Rs. ' + formatMoney(landed_cost.total_customs_tax);
    document.getElementById('lc_val_port_clearing').textContent = 'Rs. ' + formatMoney(landed_cost.port_logistics.total_port_clearing);
    document.getElementById('lc_val_total_landed').textContent = 'Rs. ' + formatMoney(landed_cost.total_landed_cost);
  }

  // 5. Progress Bar Share
  const pcts = landed_cost.cost_breakdown_percentages;
  if (pcts) {
    const barPrincipal = document.getElementById('bar_principal');
    const barTax = document.getElementById('bar_tax');
    const barLogistics = document.getElementById('bar_logistics');
    if (barPrincipal) {
      barPrincipal.style.width = pcts.vehicle_purchase_pct + '%';
      barPrincipal.title = `Vehicle Purchase: ${pcts.vehicle_purchase_pct}%`;
    }
    if (barTax) {
      barTax.style.width = pcts.customs_tax_pct + '%';
      barTax.title = `Customs Taxes: ${pcts.customs_tax_pct}%`;
    }
    if (barLogistics) {
      barLogistics.style.width = (pcts.bank_fees_pct + pcts.port_clearing_pct) + '%';
      barLogistics.title = `Bank & Port: ${(pcts.bank_fees_pct + pcts.port_clearing_pct).toFixed(1)}%`;
    }
  }
}

async function saveCurrentAssessment() {
  if (!currentAssessmentData) return;
  const saveBtn = document.getElementById('save_assessment_btn');
  saveBtn.disabled = true;
  saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';

  try {
    const res = await fetch('api/save_assessment.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(currentAssessmentData)
    });
    const result = await res.json();
    if (result.status === 'success') {
      if (window.iziToast) {
        iziToast.success({
          title: 'Assessment Saved',
          message: `Saved successfully! Assessment ID: <strong>${result.id}</strong>`,
          position: 'topRight',
          timeout: 4000,
          progressBar: true,
          icon: 'bi bi-check-circle-fill'
        });
      }
    } else {
      if (window.iziToast) {
        iziToast.error({
          title: 'Save Failed',
          message: result.message || 'Error saving assessment.',
          position: 'topRight'
        });
      }
    }
  } catch (e) {
    if (window.iziToast) {
      iziToast.error({
        title: 'Error',
        message: 'Failed to save assessment to server.',
        position: 'topRight'
      });
    }
  } finally {
    saveBtn.disabled = false;
    saveBtn.innerHTML = '<i class="bi bi-save"></i> Save Assessment';
  }
}

function formatMoney(amount) {
  if (isNaN(amount)) return '0';
  return Math.round(amount).toLocaleString('en-US');
}

function formatNumber(num) {
  if (isNaN(num)) return '0';
  return (num % 1 === 0) ? num.toLocaleString('en-US') : num.toFixed(2);
}

function debounce(func, wait) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}

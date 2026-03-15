<?php
// Reusable vehicle selector partial
// Optional inputs before include: $inputName (default 'vehicle_type'), $selected, $variant ('large')
if (!isset($inputName)) $inputName = 'vehicle_type';
if (!isset($selected)) $selected = '';
if (!isset($variant)) $variant = '';
$hidId = $inputName . '_input';
$customId = $inputName . '_custom_text';
$containerClass = 'vehicle-options' . ($variant === 'large' ? ' large' : '');
?>
<input type="hidden" name="<?php echo htmlspecialchars($inputName); ?>" id="<?php echo htmlspecialchars($hidId); ?>" value="<?php echo htmlspecialchars($selected); ?>">
<div class="<?php echo $containerClass; ?>" id="<?php echo htmlspecialchars($inputName); ?>_options" role="list">
  <button type="button" class="vehicle-option" data-value="Regular Size Car" data-image="regular" aria-pressed="false">
    <div class="icon" aria-hidden="true" data-action="forward-click"><svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M3 13h1l1-3h12l1 3h1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M5 13v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M19 13v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M7 9V6a2 2 0 012-2h6a2 2 0 012 2v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
    <span>Regular Size Car</span>
    <small>Compact / Sedan</small>
  </button>

  <button type="button" class="vehicle-option" data-value="Medium Size Car" data-image="medium" aria-pressed="false">
    <div class="icon" aria-hidden="true" data-action="forward-click"><svg viewBox="0 0 24 24" fill="none"><path d="M3 13h1l1-3h14l1 3h1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 13v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M18 13v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
    <span>Medium Size Car</span>
    <small>Hatch / Wagon</small>
  </button>

  <button type="button" class="vehicle-option" data-value="Compact SUV" data-image="suv" aria-pressed="false">
    <div class="icon" aria-hidden="true" data-action="forward-click"><svg viewBox="0 0 24 24" fill="none"><path d="M3 13h1l1-4h14l1 4h1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M7 13v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M17 13v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
    <span>Compact SUV</span>
    <small>Small crossover</small>
  </button>

  <button type="button" class="vehicle-option" data-value="Minivan" data-image="minivan" aria-pressed="false">
    <div class="icon" aria-hidden="true" data-action="forward-click"><svg viewBox="0 0 24 24" fill="none"><path d="M3 10h1l1-2h14l1 2h1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 10v5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M18 10v5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
    <span>Minivan</span>
    <small>Family van</small>
  </button>

  <button type="button" class="vehicle-option" data-value="Pickup Truck" data-image="pickup" aria-pressed="false">
    <div class="icon" aria-hidden="true" data-action="forward-click"><svg viewBox="0 0 24 24" fill="none"><path d="M3 13h1l1-3h10l3 3h1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 13v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M17 13v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
    <span>Pickup Truck</span>
    <small>Light-duty</small>
  </button>

  <button type="button" class="vehicle-option" data-value="Cargo Truck" data-image="cargo" aria-pressed="false">
    <div class="icon" aria-hidden="true" data-action="forward-click"><svg viewBox="0 0 24 24" fill="none"><path d="M2 13h14l4 4v1h-1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 13v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M18 13v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
    <span>Cargo Truck</span>
    <small>Heavy load</small>
  </button>

  <button type="button" class="vehicle-option" data-value="__custom__" aria-pressed="false">
    <div class="icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.6"/><path d="M8 12h8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></div>
    <span>Other (custom)</span>
    <small>Describe your vehicle</small>
  </button>
</div>
<div style="margin-top:8px;display:none" id="<?php echo htmlspecialchars($inputName); ?>_custom_wrap">
  <input type="text" id="<?php echo htmlspecialchars($customId); ?>" class="vehicle-custom-input" placeholder="Enter vehicle type (e.g. Coupe, Classic)" aria-label="Custom vehicle type">
</div>

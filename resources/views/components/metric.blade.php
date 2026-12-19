@props(['label', 'value', 'icon' => 'activity'])
<div class="metric">
    <div class="metric-head"><span>{{ $label }}</span><span class="metric-icon"><x-icon :name="$icon"/></span></div>
    <strong class="metric-value">{{ $value }}</strong>
</div>

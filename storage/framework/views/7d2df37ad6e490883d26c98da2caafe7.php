<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'value',
    'target' => 90,
    'size' => 'sm',
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
    'value',
    'target' => 90,
    'size' => 'sm',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $pct = (float) $value;
    if ($pct >= $target) {
        $color = 'bg-wfm-success/10 text-wfm-success border-wfm-success/20';
    } elseif ($pct >= $target - 10) {
        $color = 'bg-wfm-warning/10 text-wfm-warning border-wfm-warning/20';
    } else {
        $color = 'bg-wfm-danger/10 text-wfm-danger border-wfm-danger/20';
    }
    $sizeClass = $size === 'xs' ? 'px-1.5 py-0.5 text-[10px]' : 'px-2 py-0.5 text-xs';
?>

<span <?php echo e($attributes->merge(['class' => "inline-flex items-center gap-1 rounded border font-semibold {$color} {$sizeClass}"])); ?>>
    <span class="kpi-trend-<?php echo e($pct >= $target ? 'up' : 'down'); ?>">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($pct >= $target): ?>▲ <?php else: ?>▼ <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </span>
    <?php echo e(number_format($pct, 1)); ?>%
</span>
<?php /**PATH /var/www/opsis/resources/views/components/wfm/adherence-badge.blade.php ENDPATH**/ ?>
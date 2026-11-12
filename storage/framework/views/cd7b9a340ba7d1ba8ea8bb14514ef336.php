<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'label' => 'En Vivo',
    'color' => 'success',
    'pulse' => true,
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
    'label' => 'En Vivo',
    'color' => 'success',
    'pulse' => true,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $dotColors = [
        'success' => 'bg-wfm-success',
        'danger' => 'bg-wfm-danger',
        'warning' => 'bg-wfm-warning',
        'info' => 'bg-wfm-info',
    ];
    $dotColor = $dotColors[$color] ?? $dotColors['success'];
?>

<span <?php echo e($attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wider text-wfm-surface-muted'])); ?>>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($pulse): ?>
        <span class="live-pulse">
            <span class="live-pulse-dot" style="background-color: <?php echo e($dotColor); ?>"></span>
            <span class="live-pulse-ring" style="background-color: <?php echo e($dotColor); ?>"></span>
        </span>
    <?php else: ?>
        <span class="status-dot <?php echo e($dotColor); ?>"></span>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php echo e($label); ?>

</span>
<?php /**PATH /var/www/opsis/resources/views/components/wfm/live-indicator.blade.php ENDPATH**/ ?>
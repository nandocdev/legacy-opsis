<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'label' => 'Filtrar por',
    'clear' => false,
    'clearWire' => null,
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
    'label' => 'Filtrar por',
    'clear' => false,
    'clearWire' => null,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<div <?php echo e($attributes->merge(['class' => 'flex items-center gap-2 flex-wrap w-full'])); ?>>
    <span class="text-[10px] font-semibold uppercase tracking-wider text-wfm-surface-muted"><?php echo e($label); ?></span>

    <div class="flex items-center gap-2 flex-wrap flex-1 min-w-0">
        <?php echo e($slot); ?>

    </div>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($clear && $clearWire): ?>
        <button wire:click="<?php echo e($clearWire); ?>"
            class="text-xs font-medium text-wfm-surface-muted hover:text-wfm-navy-700 dark:hover:text-white transition-colors px-2 py-1 rounded hover:bg-wfm-surface-hover">
            Limpiar
        </button>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /var/www/opsis/resources/views/components/wfm/filter-bar.blade.php ENDPATH**/ ?>
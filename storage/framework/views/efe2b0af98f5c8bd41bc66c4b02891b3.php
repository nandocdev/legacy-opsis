<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'tour',
    'label' => 'Guía',
    'iconOnly' => false,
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
    'tour',
    'label' => 'Guía',
    'iconOnly' => false,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<button type="button"
    onclick="window.startWfmTour('<?php echo e($tour); ?>')"
    <?php echo e($attributes->merge(['class' => 'inline-flex items-center gap-1.5 px-2 py-1 rounded text-xs font-medium text-wfm-surface-muted hover:text-wfm-navy-800 dark:hover:text-white bg-wfm-surface hover:bg-wfm-surface-hover border border-wfm-surface-border transition-colors cursor-pointer select-none active:scale-95'])); ?>

    title="Iniciar guía interactiva de esta vista">
    <?php if (isset($component)) { $__componentOriginal7ff90a4ec719b449b03bf1ad0e63e8a9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7ff90a4ec719b449b03bf1ad0e63e8a9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'e60dd9d2c3a62d619c9acb38f20d5aa5::icon.question-mark-circle','data' => ['class' => 'w-3.5 h-3.5 text-wfm-blue-500']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('flux::icon.question-mark-circle'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'w-3.5 h-3.5 text-wfm-blue-500']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7ff90a4ec719b449b03bf1ad0e63e8a9)): ?>
<?php $attributes = $__attributesOriginal7ff90a4ec719b449b03bf1ad0e63e8a9; ?>
<?php unset($__attributesOriginal7ff90a4ec719b449b03bf1ad0e63e8a9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7ff90a4ec719b449b03bf1ad0e63e8a9)): ?>
<?php $component = $__componentOriginal7ff90a4ec719b449b03bf1ad0e63e8a9; ?>
<?php unset($__componentOriginal7ff90a4ec719b449b03bf1ad0e63e8a9); ?>
<?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$iconOnly): ?>
        <span><?php echo e($label); ?></span>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</button>
<?php /**PATH /var/www/opsis/resources/views/components/wfm/tour-button.blade.php ENDPATH**/ ?>
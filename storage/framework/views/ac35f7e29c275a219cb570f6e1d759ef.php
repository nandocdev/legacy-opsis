<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'status',
    'label' => null,
    'pulse' => false,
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
    'status',
    'label' => null,
    'pulse' => false,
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
    $statuses = [
        'available'  => ['dot' => 'bg-wfm-success', 'text' => 'text-wfm-success', 'label' => 'Disponible',    'icon' => 'check-circle'],
        'busy'       => ['dot' => 'bg-wfm-danger',  'text' => 'text-wfm-danger',  'label' => 'En llamada',   'icon' => 'phone'],
        'break'      => ['dot' => 'bg-wfm-warning', 'text' => 'text-wfm-warning', 'label' => 'Break',        'icon' => 'cup-hot'],
        'training'   => ['dot' => 'bg-wfm-info',    'text' => 'text-wfm-info',    'label' => 'Capacitación', 'icon' => 'academic-cap'],
        'offline'    => ['dot' => 'bg-gray-400',    'text' => 'text-gray-400',    'label' => 'Offline',      'icon' => 'x-circle'],
        'lunch'      => ['dot' => 'bg-wfm-warning', 'text' => 'text-wfm-warning', 'label' => 'Almuerzo',     'icon' => 'cake'],
        'meeting'    => ['dot' => 'bg-wfm-info',    'text' => 'text-wfm-info',    'label' => 'Reunión',      'icon' => 'users'],
        'wrapup'     => ['dot' => 'bg-amber-400',   'text' => 'text-amber-500',   'label' => 'Post-llamada', 'icon' => 'document-text'],
    ];
    $s = $statuses[$status] ?? ['dot' => 'bg-gray-400', 'text' => 'text-gray-400', 'label' => $label ?? $status, 'icon' => 'question-mark-circle'];
    $displayLabel = $label ?? $s['label'];
    $sizeClass = $size === 'xs' ? 'text-[10px]' : 'text-xs';
?>

<span <?php echo e($attributes->merge(['class' => "inline-flex items-center gap-1.5 {$sizeClass} font-medium {$s['text']}"])); ?>

    <?php if($slot): ?> x-data x-tooltip="{ text: '<?php echo e($displayLabel); ?>' }" <?php endif; ?>>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($pulse): ?>
        <span class="live-pulse">
            <span class="live-pulse-dot"></span>
            <span class="live-pulse-ring"></span>
        </span>
    <?php else: ?>
        <span class="status-dot <?php echo e($s['dot']); ?>"></span>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <span><?php echo e($displayLabel); ?></span>
    <?php echo e($slot ?? ''); ?>

</span>
<?php /**PATH /var/www/opsis/resources/views/components/wfm/agent-status.blade.php ENDPATH**/ ?>
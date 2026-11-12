<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'id' => 'chart-' . uniqid(),
    'options' => '{}',
    'legend' => null,
    'height' => '100px',
    'refreshEvent' => null,
    'updateEvent' => null,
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
    'id' => 'chart-' . uniqid(),
    'options' => '{}',
    'legend' => null,
    'height' => '100px',
    'refreshEvent' => null,
    'updateEvent' => null,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $optionsArray = is_string($options)
        ? json_decode($options, true) ?? []
        : $options;

    if ($legend !== null) {
        $optionsArray['legend'] = is_string($legend)
            ? json_decode($legend, true) ?? []
            : $legend;
    }

    $serializedOptions = json_encode($optionsArray, JSON_THROW_ON_ERROR);
?>

<div wire:ignore class="h-full">
    <div
        id="<?php echo e($id); ?>"
        style="height: <?php echo e($height); ?>"
        x-data="apexChart('<?php echo e(base64_encode($serializedOptions)); ?>')"
        <?php if($refreshEvent): ?> x-on:<?php echo e($refreshEvent); ?>.window="refresh()" <?php endif; ?>
        <?php if($updateEvent): ?> x-on:<?php echo e($updateEvent); ?>.window="update($event.detail)" <?php endif; ?>
        x-init="init"
        x-on:livewire:navigating.window="destroy"
    ></div>
</div>
<?php /**PATH /var/www/opsis/resources/views/components/apex-chart.blade.php ENDPATH**/ ?>
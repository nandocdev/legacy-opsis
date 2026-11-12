<div class="bg-white dark:bg-zinc-800 rounded-md border border-zinc-200 dark:border-zinc-700 p-4 shadow-sm" wire:poll.120s>
    <div class="flex items-center justify-between mb-4 pb-2 border-b border-zinc-100 dark:border-zinc-700">
        <h3 class="text-sm font-semibold text-zinc-900 dark:text-white uppercase tracking-wider">SLA / ASA</h3>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! $hasData): ?>
        <div class="flex items-center justify-center h-[220px]">
            <p class="text-xs text-zinc-400 dark:text-zinc-500">Sin llamadas registradas para la fecha seleccionada</p>
        </div>
    <?php else: ?>
    <?php
        $apexChartOptions = array_merge($chartOptions, [
            'yaxis' => [
                ['min' => 0, 'max' => 100, 'labels' => ['formatter' => ['__callback' => 'percent']], 'title' => ['text' => 'SLA', 'style' => ['fontSize' => '10px']]],
                ['opposite' => true, 'labels' => ['formatter' => ['__callback' => 'seconds']], 'title' => ['text' => 'ASA', 'style' => ['fontSize' => '10px']]],
            ],
            'tooltip' => [
                'shared' => true,
                'y' => [
                    ['formatter' => ['__callback' => 'percent']],
                    ['formatter' => ['__callback' => 'seconds']],
                    ['formatter' => ['__callback' => 'percent']],
                    ['formatter' => ['__callback' => 'seconds']],
                ],
            ],
        ]);
    ?>
    <?php if (isset($component)) { $__componentOriginal257180076f2292f9911cfdbdab75fb25 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal257180076f2292f9911cfdbdab75fb25 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.apex-chart','data' => ['id' => 'sla-asa-chart','options' => $apexChartOptions,'refreshEvent' => 'control-tower-refresh','height' => '220px']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('apex-chart'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => 'sla-asa-chart','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($apexChartOptions),'refresh-event' => 'control-tower-refresh','height' => '220px']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal257180076f2292f9911cfdbdab75fb25)): ?>
<?php $attributes = $__attributesOriginal257180076f2292f9911cfdbdab75fb25; ?>
<?php unset($__attributesOriginal257180076f2292f9911cfdbdab75fb25); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal257180076f2292f9911cfdbdab75fb25)): ?>
<?php $component = $__componentOriginal257180076f2292f9911cfdbdab75fb25; ?>
<?php unset($__componentOriginal257180076f2292f9911cfdbdab75fb25); ?>
<?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /var/www/opsis/app/Modules/OperationsModule/Providers/../Resources/Views/livewire/control-tower/sla-asa-chart-widget.blade.php ENDPATH**/ ?>
<div class="bg-white dark:bg-zinc-800 rounded-md border border-zinc-200 dark:border-zinc-700 p-4 shadow-sm" wire:poll.300s>
    <div class="flex items-center justify-between mb-4 pb-2 border-b border-zinc-100 dark:border-zinc-700">
        <h3 class="text-sm font-semibold text-zinc-900 dark:text-white uppercase tracking-wider">Forecast vs Real (15 min)</h3>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($hasForecast): ?>
        <?php
            $apexChartOptions = array_merge($chartOptions, [
                'yaxis' => ['labels' => ['formatter' => ['__callback' => 'integer']]],
                'tooltip' => ['shared' => true, 'y' => ['formatter' => ['__callback' => 'calls']]],
            ]);
        ?>
        <?php if (isset($component)) { $__componentOriginal257180076f2292f9911cfdbdab75fb25 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal257180076f2292f9911cfdbdab75fb25 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.apex-chart','data' => ['id' => 'forecast-comparison-chart','options' => $apexChartOptions,'height' => '220px']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('apex-chart'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => 'forecast-comparison-chart','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($apexChartOptions),'height' => '220px']); ?>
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
    <?php else: ?>
        <div class="flex flex-col items-center justify-center h-48 text-sm text-zinc-400 dark:text-zinc-500">
            <?php if (isset($component)) { $__componentOriginalc7d5f44bf2a2d803ed0b55f72f1f82e2 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc7d5f44bf2a2d803ed0b55f72f1f82e2 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'e60dd9d2c3a62d619c9acb38f20d5aa5::icon.index','data' => ['name' => 'chart-bar-square','class' => 'w-8 h-8 mb-3 text-zinc-300 dark:text-zinc-600']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('flux::icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'chart-bar-square','class' => 'w-8 h-8 mb-3 text-zinc-300 dark:text-zinc-600']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc7d5f44bf2a2d803ed0b55f72f1f82e2)): ?>
<?php $attributes = $__attributesOriginalc7d5f44bf2a2d803ed0b55f72f1f82e2; ?>
<?php unset($__attributesOriginalc7d5f44bf2a2d803ed0b55f72f1f82e2); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc7d5f44bf2a2d803ed0b55f72f1f82e2)): ?>
<?php $component = $__componentOriginalc7d5f44bf2a2d803ed0b55f72f1f82e2; ?>
<?php unset($__componentOriginalc7d5f44bf2a2d803ed0b55f72f1f82e2); ?>
<?php endif; ?>
            <p class="font-medium text-zinc-500">No hay forecast publicado para hoy</p>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /var/www/opsis/app/Modules/OperationsModule/Providers/../Resources/Views/livewire/control-tower/forecast-comparison-widget.blade.php ENDPATH**/ ?>
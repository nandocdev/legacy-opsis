<div class="bg-white dark:bg-zinc-800 rounded-md border border-zinc-200 dark:border-zinc-700 p-4 shadow-sm" wire:poll.120s>
    <div class="flex items-center justify-between mb-4 pb-2 border-b border-zinc-100 dark:border-zinc-700">
        <h3 class="text-sm font-semibold text-zinc-900 dark:text-white uppercase tracking-wider">Occupancy por Hora</h3>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($hasData): ?>
        <?php
            $apexChartOptions = array_merge($chartOptions, [
                'yaxis' => ['min' => 0, 'max' => 100, 'labels' => ['formatter' => ['__callback' => 'percent']]],
                'tooltip' => ['y' => ['formatter' => ['__callback' => 'percent']]],
            ]);
        ?>
        <?php if (isset($component)) { $__componentOriginal257180076f2292f9911cfdbdab75fb25 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal257180076f2292f9911cfdbdab75fb25 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.apex-chart','data' => ['id' => 'occupancy-chart','options' => $apexChartOptions,'refreshEvent' => 'control-tower-refresh','height' => '220px']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('apex-chart'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => 'occupancy-chart','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($apexChartOptions),'refresh-event' => 'control-tower-refresh','height' => '220px']); ?>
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
        <div class="flex flex-col items-center justify-center py-10 text-zinc-400 dark:text-zinc-500">
            <?php if (isset($component)) { $__componentOriginal82067727c95f13dc4198f80e35cb9c11 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal82067727c95f13dc4198f80e35cb9c11 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'e60dd9d2c3a62d619c9acb38f20d5aa5::icon.chart-bar','data' => ['class' => 'w-10 h-10 mb-2']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('flux::icon.chart-bar'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'w-10 h-10 mb-2']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal82067727c95f13dc4198f80e35cb9c11)): ?>
<?php $attributes = $__attributesOriginal82067727c95f13dc4198f80e35cb9c11; ?>
<?php unset($__attributesOriginal82067727c95f13dc4198f80e35cb9c11); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal82067727c95f13dc4198f80e35cb9c11)): ?>
<?php $component = $__componentOriginal82067727c95f13dc4198f80e35cb9c11; ?>
<?php unset($__componentOriginal82067727c95f13dc4198f80e35cb9c11); ?>
<?php endif; ?>
            <p class="text-sm font-medium">Sin datos de ocupación</p>
            <p class="text-xs mt-1">Las métricas por intervalo se generan cada 15 minutos.</p>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /var/www/opsis/app/Modules/OperationsModule/Providers/../Resources/Views/livewire/control-tower/occupancy-chart-widget.blade.php ENDPATH**/ ?>
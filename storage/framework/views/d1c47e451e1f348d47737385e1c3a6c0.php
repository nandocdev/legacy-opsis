<div class="grid grid-cols-2 md:grid-cols-4 gap-3">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$isHistorical): ?>
        <?php if (isset($component)) { $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wfm.kpi','data' => ['value' => $d['total_calls'] ?? 0,'label' => 'Llamadas · SLA ' . ($d['sla'] ?? 0) . '%','icon' => 'phone','color' => 'info']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wfm.kpi'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($d['total_calls'] ?? 0),'label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('Llamadas · SLA ' . ($d['sla'] ?? 0) . '%'),'icon' => 'phone','color' => 'info']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $attributes = $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $component = $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wfm.kpi','data' => ['value' => ($d['avg_handle_time'] ? number_format($d['avg_handle_time'], 1) . 's' : '--'),'label' => 'AHT (T+ACW)','comparison' => 'T ' . ($d['avg_talk_time'] ?? 0) . 's · ACW ' . ($d['avg_acw_time'] ?? 0) . 's','icon' => 'clock','color' => 'success']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wfm.kpi'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(($d['avg_handle_time'] ? number_format($d['avg_handle_time'], 1) . 's' : '--')),'label' => 'AHT (T+ACW)','comparison' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('T ' . ($d['avg_talk_time'] ?? 0) . 's · ACW ' . ($d['avg_acw_time'] ?? 0) . 's'),'icon' => 'clock','color' => 'success']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $attributes = $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $component = $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
        <?php $adhVal = is_numeric($d['adherence'] ?? null) ? (float) $d['adherence'] : 0; ?>
        <?php if (isset($component)) { $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wfm.kpi','data' => ['value' => $adhVal . '%','label' => 'Adherencia','trend' => $adhVal . '%','trendDirection' => ''.e($adhVal >= 80 ? 'up' : 'down').'','icon' => 'check-badge','color' => $adhVal >= 80 ? 'success' : ($adhVal >= 60 ? 'warning' : 'danger')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wfm.kpi'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($adhVal . '%'),'label' => 'Adherencia','trend' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($adhVal . '%'),'trend-direction' => ''.e($adhVal >= 80 ? 'up' : 'down').'','icon' => 'check-badge','color' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($adhVal >= 80 ? 'success' : ($adhVal >= 60 ? 'warning' : 'danger'))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $attributes = $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $component = $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wfm.kpi','data' => ['value' => ($d['occupancy'] ?? 0) . '%','label' => 'Ocupación','icon' => 'cpu-chip']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wfm.kpi'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(($d['occupancy'] ?? 0) . '%'),'label' => 'Ocupación','icon' => 'cpu-chip']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $attributes = $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $component = $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
    <?php else: ?>
        <?php if (isset($component)) { $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wfm.kpi','data' => ['value' => ($d['productivity_pct'] ?? 0) . '%','label' => 'Productividad','icon' => 'chart-pie','color' => 'info']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wfm.kpi'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(($d['productivity_pct'] ?? 0) . '%'),'label' => 'Productividad','icon' => 'chart-pie','color' => 'info']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $attributes = $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $component = $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wfm.kpi','data' => ['value' => $d['handled_calls'] ?? 0,'label' => 'Llamadas Atendidas','icon' => 'phone','color' => 'success']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wfm.kpi'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($d['handled_calls'] ?? 0),'label' => 'Llamadas Atendidas','icon' => 'phone','color' => 'success']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $attributes = $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $component = $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wfm.kpi','data' => ['value' => ($d['avg_handle_time'] ?? 0) . 's','label' => 'AHT Promedio','icon' => 'clock']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wfm.kpi'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(($d['avg_handle_time'] ?? 0) . 's'),'label' => 'AHT Promedio','icon' => 'clock']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $attributes = $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $component = $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wfm.kpi','data' => ['value' => gmdate('H:i:s', $d['aux_seconds'] ?? 0),'label' => 'Tiempo Auxiliar','icon' => 'clock','color' => 'warning']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wfm.kpi'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(gmdate('H:i:s', $d['aux_seconds'] ?? 0)),'label' => 'Tiempo Auxiliar','icon' => 'clock','color' => 'warning']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $attributes = $__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__attributesOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896)): ?>
<?php $component = $__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896; ?>
<?php unset($__componentOriginal5d662f5bf6b3c74d875ef66a3d36a896); ?>
<?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /var/www/opsis/app/Modules/WfmModule/Providers/../Resources/Views/livewire/my-day/kpi-widget.blade.php ENDPATH**/ ?>
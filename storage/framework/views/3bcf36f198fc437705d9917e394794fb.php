<div class="bg-white dark:bg-zinc-800 rounded-md border border-zinc-200 dark:border-zinc-700 p-4 shadow-sm" wire:poll.30s>
    <div class="flex items-center justify-between mb-4 pb-2 border-b border-zinc-100 dark:border-zinc-700">
        <h3 class="text-sm font-semibold text-zinc-900 dark:text-white uppercase tracking-wider">Estado Operacional</h3>
        <span class="text-xs font-medium text-zinc-500">Total: <?php echo e($total); ?> agentes</span>
    </div>
    
    <div class="space-y-3">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <div class="flex items-center gap-4">
                <span class="w-20 text-xs font-medium text-zinc-700 dark:text-zinc-300"><?php echo e($status['label']); ?></span>
                <div class="flex-1 flex items-center">
                    <div class="bg-zinc-100 dark:bg-zinc-700 h-6 flex items-center justify-end px-2 transition-all duration-500 <?php echo e($status['color']); ?> rounded-sm"
                         style="width: <?php echo e(max(2, $status['pct'])); ?>%">
                    </div>
                    <span class="ml-2 text-xs font-bold text-zinc-800 dark:text-zinc-200 w-8"><?php echo e($status['count']); ?></span>
                </div>
                <span class="w-12 text-right text-xs text-zinc-500 dark:text-zinc-400"><?php echo e($status['pct']); ?>%</span>
            </div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    </div>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($offlineCount > 0): ?>
        <div class="mt-3 pt-3 border-t border-zinc-100 dark:border-zinc-700 flex items-center justify-between text-xs">
            <span class="text-zinc-500 dark:text-zinc-400">Desconectados</span>
            <span class="font-bold text-zinc-400"><?php echo e($offlineCount); ?></span>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /var/www/opsis/app/Modules/OperationsModule/Providers/../Resources/Views/livewire/control-tower/operational-status-widget.blade.php ENDPATH**/ ?>
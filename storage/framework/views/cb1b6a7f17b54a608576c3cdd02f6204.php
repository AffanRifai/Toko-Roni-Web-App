<?php $__env->startSection('title', 'Detail Transaksi #' . $transaction->invoice_number); ?>

<?php $__env->startSection('content'); ?>
    <div class="min-h-screen bg-gray-50">
        <div class="container mx-auto px-4 py-6 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="mb-6 bg-white rounded-xl shadow-sm p-4 md:p-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-center">
                        <div class="bg-blue-100 p-3 rounded-full mr-4">
                            <i class="fas fa-receipt text-blue-600 text-xl"></i>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900 mb-1">Detail Transaksi</h1>
                            <p class="text-gray-600">
                                <i class="fas fa-calendar-alt mr-2"></i>
                                <?php echo e($transaction->created_at->format('d F Y, H:i')); ?>

                            </p>
                        </div>
                    </div>
                    <div class="bg-blue-50 border border-blue-200 rounded-full px-4 py-2 flex items-center gap-3">
                        <span class="font-bold text-blue-700">
                            <i class="fas fa-hashtag mr-2"></i>
                            <?php echo e($transaction->invoice_number); ?>

                        </span>
                        <?php if($transaction->delivery): ?>
                            <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-medium">
                                <i class="fas fa-truck mr-1"></i>
                                <?php echo e(str_replace('_', ' ', ucfirst($transaction->delivery->status))); ?>

                            </span>
                        <?php endif; ?>
                        <?php if($transaction->need_delivery && !$transaction->delivery): ?>
                            <span class="px-2 py-1 bg-yellow-100 text-yellow-700 rounded-full text-xs font-medium">
                                <i class="fas fa-clock mr-1"></i>
                                Menunggu Pengiriman
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="flex flex-col lg:flex-row gap-6">
                <!-- Main Content -->
                <div class="lg:w-2/3 space-y-6">
                    <!-- Informasi Toko dan Pelanggan -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Informasi Toko -->
                        <div class="bg-white rounded-xl shadow-sm p-5">
                            <div class="flex items-center mb-4">
                                <div class="bg-cyan-100 p-2 rounded-full mr-3">
                                    <i class="fas fa-store text-cyan-600"></i>
                                </div>
                                <h2 class="font-bold text-gray-900">Informasi Toko</h2>
                            </div>
                            <div class="space-y-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600">Kasir</span>
                                    <span class="font-medium text-gray-900"><?php echo e($transaction->user->name); ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600">Status</span>
                                    <span class="bg-green-100 text-green-800 text-sm font-medium px-3 py-1 rounded-full">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        Selesai
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Informasi Pelanggan -->
                        <div class="bg-white rounded-xl shadow-sm p-5">
                            <div class="flex items-center mb-4">
                                <div class="bg-yellow-100 p-2 rounded-full mr-3">
                                    <i class="fas fa-user text-yellow-600"></i>
                                </div>
                                <h2 class="font-bold text-gray-900">Informasi Pelanggan</h2>
                            </div>
                            <div class="space-y-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600">Nama</span>
                                    <span class="font-medium text-gray-900"><?php echo e($transaction->customer_name); ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600">Telepon</span>
                                    <span class="font-medium text-gray-900"><?php echo e($transaction->customer_phone ?? '-'); ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600">Pembayaran</span>
                                    <?php
                                        $paymentColors = [
                                            'cash' => ['bg' => 'bg-green-100', 'text' => 'text-green-800', 'border' => 'border-green-200'],
                                            'debit_card' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'border' => 'border-blue-200'],
                                            'credit_card' => ['bg' => 'bg-cyan-100', 'text' => 'text-cyan-800', 'border' => 'border-cyan-200'],
                                            'e_wallet' => ['bg' => 'bg-red-100', 'text' => 'text-red-800', 'border' => 'border-red-200'],
                                        ];
                                        $paymentIcons = [
                                            'cash' => 'money-bill-wave',
                                            'debit_card' => 'credit-card',
                                            'credit_card' => 'credit-card',
                                            'e_wallet' => 'mobile-alt',
                                        ];
                                        $paymentConfig = $paymentColors[$transaction->payment_method] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-800', 'border' => 'border-gray-200'];
                                        $paymentIcon = $paymentIcons[$transaction->payment_method] ?? 'credit-card';
                                    ?>
                                    <span class="px-3 py-1 rounded-full text-sm font-medium <?php echo e($paymentConfig['bg']); ?> <?php echo e($paymentConfig['text']); ?> border <?php echo e($paymentConfig['border']); ?>">
                                        <i class="fas fa-<?php echo e($paymentIcon); ?> mr-1"></i>
                                        <?php echo e(ucfirst(str_replace('_', ' ', $transaction->payment_method))); ?>

                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Daftar Produk dengan Status Pengiriman -->
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <div class="border-b border-gray-200 px-5 py-4">
                            <div class="flex justify-between items-center">
                                <h2 class="font-bold text-gray-900 text-lg">
                                    <i class="fas fa-shopping-cart text-blue-600 mr-2"></i>
                                    Daftar Produk
                                </h2>
                                <span class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-sm font-medium">
                                    <?php echo e($transaction->items->count()); ?> Item
                                </span>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700 uppercase tracking-wider">#</th>
                                        <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700 uppercase tracking-wider">Produk</th>
                                        <th class="text-center py-3 px-4 text-sm font-semibold text-gray-700 uppercase tracking-wider">Harga</th>
                                        <th class="text-center py-3 px-4 text-sm font-semibold text-gray-700 uppercase tracking-wider">Qty</th>
                                        <th class="text-right py-3 px-4 text-sm font-semibold text-gray-700 uppercase tracking-wider">Subtotal</th>
                                        <?php if($transaction->need_delivery): ?>
                                        <th class="text-center py-3 px-4 text-sm font-semibold text-gray-700 uppercase tracking-wider">Status</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php $__currentLoopData = $transaction->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $isDelivered = $transaction->items_to_deliver_list->contains('id', $item->product_id);
                                            $isTaken = $transaction->items_taken_list->contains('id', $item->product_id);
                                        ?>
                                        <tr class="hover:bg-gray-50 transition-colors duration-150">
                                            <td class="py-4 px-4 text-gray-500 font-medium"><?php echo e($loop->iteration); ?></td>
                                            <td class="py-4 px-4">
                                                <div class="flex items-center">
                                                    <div class="bg-gray-100 p-2 rounded-full mr-3">
                                                        <i class="fas fa-box text-gray-500"></i>
                                                    </div>
                                                    <div>
                                                        <div class="font-semibold text-gray-900"><?php echo e($item->product->name); ?></div>
                                                        <div class="text-sm text-gray-500">
                                                            <i class="fas fa-barcode mr-1"></i>
                                                            <?php echo e($item->product->code ?? 'N/A'); ?>

                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-4 px-4 text-center">
                                                <span class="font-semibold text-gray-900">
                                                    Rp <?php echo e(number_format($item->price, 0, ',', '.')); ?>

                                                </span>
                                            </td>
                                            <td class="py-4 px-4 text-center">
                                                <span class="bg-blue-100 text-blue-700 px-2 py-1 rounded text-sm font-semibold">
                                                    <?php echo e($item->qty); ?>

                                                </span>
                                            </td>
                                            <td class="py-4 px-4 text-right">
                                                <span class="font-bold text-gray-900">
                                                    Rp <?php echo e(number_format($item->subtotal, 0, ',', '.')); ?>

                                                </span>
                                            </td>
                                            <?php if($transaction->need_delivery): ?>
                                            <td class="py-4 px-4 text-center">
                                                <?php if($isDelivered): ?>
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                        <i class="fas fa-truck mr-1"></i> Dikirim
                                                    </span>
                                                <?php elseif($isTaken): ?>
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                        <i class="fas fa-shopping-bag mr-1"></i> Dibawa
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                        <i class="fas fa-store mr-1"></i> Di Toko
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Informasi Pengiriman (Jika perlu dikirim) -->
                    <?php if($transaction->need_delivery): ?>
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <div class="border-b border-gray-200 px-5 py-4 bg-gradient-to-r from-blue-50 to-indigo-50">
                            <h2 class="font-bold text-gray-900 text-lg flex items-center gap-2">
                                <i class="fas fa-truck text-blue-600"></i>
                                Informasi Pengiriman
                            </h2>
                        </div>
                        <div class="p-5">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Data Penerima -->
                                <div class="space-y-3">
                                    <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                                        <i class="fas fa-user-circle text-blue-500"></i>
                                        Data Penerima
                                    </h3>
                                    <div class="bg-gray-50 rounded-lg p-4 space-y-2">
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Nama:</span>
                                            <span class="font-medium text-gray-900"><?php echo e($transaction->recipient_name ?? $transaction->customer_name); ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Telepon:</span>
                                            <span class="font-medium text-gray-900"><?php echo e($transaction->recipient_phone ?? $transaction->customer_phone ?? '-'); ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Alamat:</span>
                                            <span class="font-medium text-gray-900 text-right"><?php echo e($transaction->delivery_address); ?></span>
                                        </div>
                                        <?php if($transaction->desired_delivery_date): ?>
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Tanggal:</span>
                                            <span class="font-medium text-gray-900"><?php echo e($transaction->desired_delivery_date->format('d/m/Y')); ?></span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Ringkasan Barang -->
                                <div class="space-y-3">
                                    <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                                        <i class="fas fa-boxes text-green-500"></i>
                                        Ringkasan Barang
                                    </h3>
                                    <div class="bg-gray-50 rounded-lg p-4">
                                        <div class="flex justify-between items-center mb-3 pb-2 border-b border-gray-200">
                                            <span class="text-gray-600">Barang Dikirim:</span>
                                            <span class="font-semibold text-blue-600"><?php echo e($transaction->total_items_to_deliver); ?> item</span>
                                        </div>
                                        <?php if($transaction->items_to_deliver_list->isNotEmpty()): ?>
                                            <div class="space-y-1 mb-3">
                                                <?php $__currentLoopData = $transaction->items_to_deliver_list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <div class="flex justify-between text-sm">
                                                        <span class="text-gray-700"><?php echo e($item['name']); ?></span>
                                                        <span class="font-medium text-gray-900"><?php echo e($item['qty']); ?> pcs</span>
                                                    </div>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </div>
                                        <?php endif; ?>

                                        <div class="flex justify-between items-center my-3 py-2 border-t border-gray-200">
                                            <span class="text-gray-600">Barang Dibawa:</span>
                                            <span class="font-semibold text-green-600"><?php echo e($transaction->total_items_taken); ?> item</span>
                                        </div>
                                        <?php if($transaction->items_taken_list->isNotEmpty()): ?>
                                            <div class="space-y-1">
                                                <?php $__currentLoopData = $transaction->items_taken_list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <div class="flex justify-between text-sm">
                                                        <span class="text-gray-700"><?php echo e($item['name']); ?></span>
                                                        <span class="font-medium text-gray-900"><?php echo e($item['qty']); ?> pcs</span>
                                                    </div>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Biaya & Catatan -->
                                <?php if($transaction->delivery_fee > 0 || $transaction->delivery_notes): ?>
                                <div class="md:col-span-2 space-y-3">
                                    <?php if($transaction->delivery_fee > 0): ?>
                                    <div class="flex justify-between items-center bg-blue-50 rounded-lg p-3">
                                        <span class="text-gray-700 font-medium">Biaya Pengiriman:</span>
                                        <span class="font-bold text-blue-600 text-lg">Rp <?php echo e(number_format($transaction->delivery_fee, 0, ',', '.')); ?></span>
                                    </div>
                                    <?php endif; ?>

                                    <?php if($transaction->delivery_notes): ?>
                                    <div class="bg-yellow-50 rounded-lg p-3">
                                        <span class="text-gray-700 font-medium block mb-1">Catatan:</span>
                                        <p class="text-gray-800"><?php echo e($transaction->delivery_notes); ?></p>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Ringkasan Pembayaran -->
                    <div class="bg-white rounded-xl shadow-sm">
                        <div class="border-b border-gray-200 px-5 py-4">
                            <h2 class="font-bold text-gray-900 text-lg">
                                <i class="fas fa-file-invoice-dollar text-blue-600 mr-2"></i>
                                Ringkasan Pembayaran
                            </h2>
                        </div>
                        <div class="p-5">
                            <div class="max-w-2xl mx-auto">
                                <div class="bg-gradient-to-br from-white to-gray-50 rounded-lg border border-gray-200 p-6">
                                    <!-- Subtotal -->
                                    <div class="flex justify-between items-center py-2">
                                        <span class="text-gray-600">Subtotal</span>
                                        <span class="font-medium text-gray-900">
                                            Rp <?php echo e(number_format($transaction->items->sum('subtotal'), 0, ',', '.')); ?>

                                        </span>
                                    </div>

                                    <!-- Discount -->
                                    <?php if($transaction->discount > 0): ?>
                                        <div class="flex justify-between items-center py-2 text-red-600">
                                            <span>Diskon (<?php echo e($transaction->discount); ?>%)</span>
                                            <span class="font-medium">
                                                - Rp <?php echo e(number_format(($transaction->items->sum('subtotal') * $transaction->discount) / 100, 0, ',', '.')); ?>

                                            </span>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Delivery Fee -->
                                    <?php if($transaction->delivery_fee > 0): ?>
                                    <div class="flex justify-between items-center py-2">
                                        <span class="text-gray-600">Biaya Pengiriman</span>
                                        <span class="font-medium text-blue-600">
                                            + Rp <?php echo e(number_format($transaction->delivery_fee, 0, ',', '.')); ?>

                                        </span>
                                    </div>
                                    <?php endif; ?>

                                    <!-- Total -->
                                    <div class="flex justify-between items-center py-4 border-t border-b border-gray-200 my-2">
                                        <span class="font-bold text-lg text-gray-900">Total Bayar</span>
                                        <span class="font-bold text-2xl text-blue-600">
                                            Rp <?php echo e(number_format($transaction->total_amount + ($transaction->delivery_fee ?? 0), 0, ',', '.')); ?>

                                        </span>
                                    </div>

                                    <!-- Cash Payment Details -->
                                    <?php if($transaction->payment_method === 'cash'): ?>
                                        <div class="mt-6">
                                            <div class="flex justify-between items-center py-2">
                                                <span class="text-gray-600">Cash Diterima</span>
                                                <span class="font-medium text-gray-900">
                                                    Rp <?php echo e(number_format($transaction->cash_received, 0, ',', '.')); ?>

                                                </span>
                                            </div>
                                            <div class="flex justify-between items-center py-4 bg-green-50 rounded-lg px-4">
                                                <span class="font-bold text-green-700">Kembalian</span>
                                                <span class="font-bold text-xl text-green-700">
                                                    <i class="fas fa-arrow-right mr-2"></i>
                                                    Rp <?php echo e(number_format($transaction->change, 0, ',', '.')); ?>

                                                </span>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="lg:w-1/3 space-y-6">
                    <!-- Success Alert -->
                    <?php if(session('success')): ?>
                        <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-lg shadow-sm">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 mr-3">
                                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                                </div>
                                <div class="flex-1">
                                    <h3 class="font-bold text-green-800 mb-1">Sukses!</h3>
                                    <p class="text-green-700"><?php echo e(session('success')); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- ========== FITUR PENGIRIMAN ========== -->
                    <?php if(auth()->user()->role === 'kasir' || auth()->user()->role === 'owner'): ?>
                        <?php if($transaction->need_delivery && !$transaction->delivery): ?>
                            <!-- Form Konfirmasi Pengiriman (Jika sudah dicatat saat transaksi) -->
                            <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-green-500">
                                <h3 class="font-bold text-gray-900 mb-4">
                                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                    Pengiriman Tercatat
                                </h3>
                                <div class="space-y-3">
                                    <p class="text-sm text-gray-600">
                                        Pengiriman sudah dicatat saat transaksi. Menunggu diproses oleh logistik.
                                    </p>
                                    <div class="bg-blue-50 rounded-lg p-3 text-sm">
                                        <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                                        Status: <span class="font-semibold text-blue-700">Menunggu Konfirmasi Logistik</span>
                                    </div>
                                    <button onclick="createDeliveryRequest()"
                                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-4 rounded-lg transition-colors">
                                        <i class="fas fa-paper-plane mr-2"></i>
                                        Kirim ke Logistik
                                    </button>
                                </div>
                            </div>
                        <?php elseif(!$transaction->need_delivery && !$transaction->delivery): ?>
                            <!-- Form Pengiriman (Hanya untuk Kasir/Owner) -->
                            <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-blue-500">
                                <h3 class="font-bold text-gray-900 mb-4">
                                    <i class="fas fa-truck text-blue-500 mr-2"></i>
                                    Opsi Pengiriman
                                </h3>

                                <form action="<?php echo e(route('delivery.request', $transaction)); ?>" method="POST" class="space-y-4">
                                    <?php echo csrf_field(); ?>

                                    <!-- Pilih Jenis Pengiriman -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-3">
                                            Apakah perlu dikirim?
                                        </label>
                                        <div class="space-y-3">
                                            <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50 transition-colors">
                                                <input type="radio" name="need_delivery" value="yes" class="mr-3" onchange="toggleDeliveryOptions(true)">
                                                <div>
                                                    <span class="font-medium text-gray-900">Ya, perlu dikirim</span>
                                                    <p class="text-xs text-gray-500">Pesanan akan diantar ke alamat pelanggan</p>
                                                </div>
                                            </label>

                                            <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50 transition-colors">
                                                <input type="radio" name="need_delivery" value="no" class="mr-3" onchange="toggleDeliveryOptions(false)" checked>
                                                <div>
                                                    <span class="font-medium text-gray-900">Tidak perlu dikirim</span>
                                                    <p class="text-xs text-gray-500">Pelanggan ambil sendiri di toko</p>
                                                </div>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Delivery Options (Hidden by default) -->
                                    <div id="deliveryOptions" class="space-y-4 hidden">
                                        <!-- Data Penerima -->
                                        <div class="grid grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                                    Nama Penerima
                                                </label>
                                                <input type="text" name="recipient_name"
                                                       value="<?php echo e($transaction->customer_name); ?>"
                                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                                    No. Telepon
                                                </label>
                                                <input type="text" name="recipient_phone"
                                                       value="<?php echo e($transaction->customer_phone); ?>"
                                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                                Alamat Pengiriman
                                            </label>
                                            <textarea name="delivery_address" rows="2"
                                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                                placeholder="Masukkan alamat lengkap"><?php echo e($transaction->customer_address ?? ''); ?></textarea>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                                Tanggal Pengiriman
                                            </label>
                                            <input type="date" name="desired_delivery_date"
                                                   value="<?php echo e(now()->addDays(2)->format('Y-m-d')); ?>"
                                                   min="<?php echo e(now()->addDay()->format('Y-m-d')); ?>"
                                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                        </div>

                                        <!-- Pilih Barang yang Akan Dikirim -->
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                                Barang yang Akan Dikirim
                                            </label>
                                            <div class="bg-gray-50 rounded-lg p-3 max-h-48 overflow-y-auto">
                                                <?php $__currentLoopData = $transaction->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <label class="flex items-center p-2 hover:bg-white rounded cursor-pointer">
                                                    <input type="checkbox" name="items_to_deliver[]"
                                                           value="<?php echo e($item->product_id); ?>"
                                                           class="mr-3 text-blue-600 rounded">
                                                    <span class="flex-1 text-sm"><?php echo e($item->product->name); ?></span>
                                                    <span class="text-sm font-medium text-gray-700"><?php echo e($item->qty); ?> pcs</span>
                                                </label>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                                Pilih Kendaraan
                                            </label>
                                            <select name="vehicle_type" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                                <option value="motor">Motor</option>
                                                <option value="mobil">Mobil</option>
                                                <option value="truck">Truck</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                                Biaya Pengiriman (Rp)
                                            </label>
                                            <input type="number" name="delivery_fee" min="0" step="1000" value="0"
                                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                                Catatan Pengiriman
                                            </label>
                                            <textarea name="delivery_notes" rows="2"
                                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                                placeholder="Catatan tambahan untuk kurir"></textarea>
                                        </div>

                                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 text-sm text-yellow-800">
                                            <i class="fas fa-info-circle mr-2"></i>
                                            Pesanan akan diteruskan ke bagian logistik untuk ditugaskan ke kurir.
                                        </div>
                                    </div>

                                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-4 rounded-lg transition-colors">
                                        <i class="fas fa-paper-plane mr-2"></i>
                                        Kirim ke Logistik
                                    </button>
                                </form>
                            </div>
                        <?php elseif($transaction->delivery): ?>
                            <!-- Status Pengiriman (Jika sudah ada delivery) -->
                            <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-green-500">
                                <h3 class="font-bold text-gray-900 mb-4 flex items-center justify-between">
                                    <span>
                                        <i class="fas fa-truck text-green-500 mr-2"></i>
                                        Status Pengiriman
                                    </span>
                                    <span class="px-2 py-1 rounded-full text-xs font-medium <?php echo e($transaction->delivery->getStatusBadgeClass()); ?>">
                                        <i class="fas <?php echo e($transaction->delivery->getStatusIcon()); ?> mr-1"></i>
                                        <?php echo e(ucfirst(str_replace('_', ' ', $transaction->delivery->status))); ?>

                                    </span>
                                </h3>

                                <div class="space-y-4">
                                    <!-- Timeline Pengiriman -->
                                    <div class="relative">
                                        <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-200"></div>

                                        <!-- Pesanan Diterima -->
                                        <div class="flex items-start mb-6 relative">
                                            <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center text-white z-10">
                                                <i class="fas fa-check text-sm"></i>
                                            </div>
                                            <div class="ml-4 flex-1">
                                                <h4 class="font-semibold text-gray-900">Pesanan Diterima</h4>
                                                <p class="text-xs text-gray-500"><?php echo e($transaction->delivery->created_at->format('d/m/Y H:i')); ?></p>
                                            </div>
                                        </div>

                                        <!-- Diproses Logistik -->
                                        <div class="flex items-start mb-6 relative">
                                            <div class="w-8 h-8 rounded-full <?php echo e(!in_array($transaction->delivery->status, ['pending']) ? 'bg-green-500' : 'bg-gray-300'); ?> flex items-center justify-center text-white z-10">
                                                <i class="fas <?php echo e(!in_array($transaction->delivery->status, ['pending']) ? 'fa-check' : 'fa-clock'); ?> text-sm"></i>
                                            </div>
                                            <div class="ml-4 flex-1">
                                                <h4 class="font-semibold text-gray-900">Diproses Logistik</h4>
                                                <?php if($transaction->delivery->updated_at && $transaction->delivery->status != 'pending'): ?>
                                                    <p class="text-xs text-gray-500"><?php echo e($transaction->delivery->updated_at->format('d/m/Y H:i')); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <!-- Ditugaskan ke Kurir -->
                                        <div class="flex items-start mb-6 relative">
                                            <div class="w-8 h-8 rounded-full <?php echo e($transaction->delivery->driver_id ? 'bg-green-500' : 'bg-gray-300'); ?> flex items-center justify-center text-white z-10">
                                                <i class="fas <?php echo e($transaction->delivery->driver_id ? 'fa-check' : 'fa-user'); ?> text-sm"></i>
                                            </div>
                                            <div class="ml-4 flex-1">
                                                <h4 class="font-semibold text-gray-900">Ditugaskan ke Kurir</h4>
                                                <?php if($transaction->delivery->driver): ?>
                                                    <p class="text-sm text-gray-800"><?php echo e($transaction->delivery->driver->name); ?></p>
                                                    <p class="text-xs text-gray-500"><?php echo e($transaction->delivery->driver->phone ?? '-'); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <!-- Dalam Perjalanan -->
                                        <?php if(in_array($transaction->delivery->status, ['on_delivery', 'delivered'])): ?>
                                        <div class="flex items-start mb-6 relative">
                                            <div class="w-8 h-8 rounded-full <?php echo e($transaction->delivery->status == 'delivered' ? 'bg-green-500' : 'bg-orange-500'); ?> flex items-center justify-center text-white z-10">
                                                <i class="fas fa-truck text-sm"></i>
                                            </div>
                                            <div class="ml-4 flex-1">
                                                <h4 class="font-semibold text-gray-900">Dalam Perjalanan</h4>
                                                <?php if($transaction->delivery->start_delivery_time): ?>
                                                    <p class="text-xs text-gray-500"><?php echo e($transaction->delivery->start_delivery_time->format('d/m/Y H:i')); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>

                                        <!-- Terkirim -->
                                        <div class="flex items-start relative">
                                            <div class="w-8 h-8 rounded-full <?php echo e($transaction->delivery->status == 'delivered' ? 'bg-green-500' : 'bg-gray-300'); ?> flex items-center justify-center text-white z-10">
                                                <i class="fas <?php echo e($transaction->delivery->status == 'delivered' ? 'fa-check' : 'fa-truck'); ?> text-sm"></i>
                                            </div>
                                            <div class="ml-4 flex-1">
                                                <h4 class="font-semibold text-gray-900">Terkirim</h4>
                                                <?php if($transaction->delivery->delivered_at): ?>
                                                    <p class="text-xs text-gray-500"><?php echo e($transaction->delivery->delivered_at->format('d/m/Y H:i')); ?></p>
                                                <?php endif; ?>
                                                <?php if($transaction->delivery->recipient_name): ?>
                                                    <p class="text-xs text-gray-600 mt-1">Penerima: <?php echo e($transaction->delivery->recipient_name); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Info Pengiriman -->
                                    <div class="bg-gray-50 rounded-lg p-4 space-y-3">
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-600">Kendaraan:</span>
                                            <span class="font-medium text-gray-900"><?php echo e(ucfirst($transaction->delivery->vehicle_type ?? 'motor')); ?></span>
                                        </div>
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-600">Alamat:</span>
                                            <span class="font-medium text-gray-900 text-right"><?php echo e($transaction->delivery->address ?? $transaction->delivery->destination); ?></span>
                                        </div>
                                        <?php if($transaction->delivery->notes): ?>
                                        <div class="text-sm">
                                            <span class="text-gray-600">Catatan:</span>
                                            <p class="text-gray-800 mt-1 bg-white p-2 rounded"><?php echo e($transaction->delivery->notes); ?></p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <!-- Action Buttons -->
                    <div class="bg-white rounded-xl shadow-sm p-5">
                        <h3 class="font-bold text-gray-900 mb-4">
                            <i class="fas fa-bolt text-yellow-500 mr-2"></i>
                            Aksi Cepat
                        </h3>
                        <div class="space-y-3">
                            <a href="<?php echo e(route('transactions.create')); ?>"
                               class="w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white font-semibold py-3 px-4 rounded-lg hover:from-blue-700 hover:to-blue-800 transition-all duration-300 shadow-md hover:shadow-lg flex items-center justify-center">
                                <i class="fas fa-plus-circle mr-2"></i>
                                Transaksi Baru
                            </a>
                            <a href="<?php echo e(route('transactions.print', $transaction)); ?>"
                               target="_blank"
                               class="w-full border-2 border-blue-600 text-blue-600 font-semibold py-3 px-4 rounded-lg hover:bg-blue-50 transition-colors duration-200 flex items-center justify-center">
                                <i class="fas fa-print mr-2"></i>
                                Print Struk
                            </a>
                            <a href="<?php echo e(route('transactions.history')); ?>"
                               class="w-full border-2 border-gray-300 text-gray-700 font-semibold py-3 px-4 rounded-lg hover:bg-gray-50 transition-colors duration-200 flex items-center justify-center">
                                <i class="fas fa-history mr-2"></i>
                                Lihat Riwayat
                            </a>
                        </div>
                    </div>

                    <!-- Transaction Stats -->
                    <div class="bg-white rounded-xl shadow-sm p-5">
                        <h3 class="font-bold text-gray-900 mb-4">
                            <i class="fas fa-chart-bar text-cyan-500 mr-2"></i>
                            Statistik Transaksi
                        </h3>
                        <div class="grid grid-cols-2 gap-3">
                            <!-- ID Transaksi -->
                            <div class="bg-gradient-to-br from-white to-blue-50 border border-blue-100 rounded-lg p-4 text-center transition-transform duration-300 hover:-translate-y-1">
                                <div class="text-blue-500 mb-2">
                                    <i class="fas fa-hashtag text-2xl"></i>
                                </div>
                                <div class="font-bold text-2xl text-gray-900">#<?php echo e($transaction->id); ?></div>
                                <div class="text-sm text-gray-500 mt-1">ID Transaksi</div>
                            </div>

                            <!-- Total Item -->
                            <div class="bg-gradient-to-br from-white to-green-50 border border-green-100 rounded-lg p-4 text-center transition-transform duration-300 hover:-translate-y-1">
                                <div class="text-green-500 mb-2">
                                    <i class="fas fa-box text-2xl"></i>
                                </div>
                                <div class="font-bold text-2xl text-gray-900"><?php echo e($transaction->items->sum('qty')); ?></div>
                                <div class="text-sm text-gray-500 mt-1">Total Item</div>
                            </div>

                            <!-- Jenis Produk -->
                            <div class="bg-gradient-to-br from-white to-yellow-50 border border-yellow-100 rounded-lg p-4 text-center transition-transform duration-300 hover:-translate-y-1">
                                <div class="text-yellow-500 mb-2">
                                    <i class="fas fa-tags text-2xl"></i>
                                </div>
                                <div class="font-bold text-2xl text-gray-900"><?php echo e($transaction->items->count()); ?></div>
                                <div class="text-sm text-gray-500 mt-1">Jenis Produk</div>
                            </div>

                            <!-- Waktu -->
                            <div class="bg-gradient-to-br from-white to-cyan-50 border border-cyan-100 rounded-lg p-4 text-center transition-transform duration-300 hover:-translate-y-1">
                                <div class="text-cyan-500 mb-2">
                                    <i class="fas fa-clock text-2xl"></i>
                                </div>
                                <div class="font-bold text-lg text-gray-900"><?php echo e($transaction->created_at->diffForHumans()); ?></div>
                                <div class="text-sm text-gray-500 mt-1">Waktu</div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Info -->
                    <div class="bg-white rounded-xl shadow-sm p-5">
                        <h3 class="font-bold text-gray-900 mb-4">
                            <i class="fas fa-info-circle text-blue-500 mr-2"></i>
                            Info Cepat
                        </h3>
                        <div class="bg-gradient-to-br from-white to-gray-50 rounded-lg border border-gray-200 p-4">
                            <div class="flex justify-between items-center py-2 border-b border-gray-100">
                                <span class="text-gray-600">Tanggal</span>
                                <span class="font-medium text-gray-900"><?php echo e($transaction->created_at->format('d/m/Y')); ?></span>
                            </div>
                            <div class="flex justify-between items-center py-2 border-b border-gray-100">
                                <span class="text-gray-600">Jam</span>
                                <span class="font-medium text-gray-900"><?php echo e($transaction->created_at->format('H:i')); ?></span>
                            </div>
                            <div class="flex justify-between items-center py-2">
                                <span class="text-gray-600">Lokasi</span>
                                <span class="font-medium text-gray-900">Kasir <?php echo e($transaction->user->name); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden Form untuk Create Delivery -->
    <form id="createDeliveryForm" action="<?php echo e(route('delivery.request', $transaction)); ?>" method="POST" class="hidden">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="need_delivery" value="yes">
        <input type="hidden" name="recipient_name" value="<?php echo e($transaction->recipient_name); ?>">
        <input type="hidden" name="recipient_phone" value="<?php echo e($transaction->recipient_phone); ?>">
        <input type="hidden" name="delivery_address" value="<?php echo e($transaction->delivery_address); ?>">
        <input type="hidden" name="desired_delivery_date" value="<?php echo e($transaction->desired_delivery_date); ?>">
        <input type="hidden" name="delivery_notes" value="<?php echo e($transaction->delivery_notes); ?>">
        <input type="hidden" name="delivery_fee" value="<?php echo e($transaction->delivery_fee); ?>">
        <?php if($transaction->items_to_deliver): ?>
            <?php $__currentLoopData = $transaction->items_to_deliver_list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <input type="hidden" name="items_to_deliver[]" value="<?php echo e($item['id']); ?>">
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>
    </form>

    <!-- JavaScript Interactivity -->
    <script>
        function toggleDeliveryOptions(show) {
            const deliveryOptions = document.getElementById('deliveryOptions');
            if (deliveryOptions) {
                if (show) {
                    deliveryOptions.classList.remove('hidden');
                } else {
                    deliveryOptions.classList.add('hidden');
                }
            }
        }

        function createDeliveryRequest() {
            document.getElementById('createDeliveryForm').submit();
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Animasi pada hover statistik
            const statCards = document.querySelectorAll('.bg-gradient-to-br');
            statCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                });

                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Print button loading state
            const printButton = document.querySelector('a[href*="print"]');
            if (printButton) {
                printButton.addEventListener('click', function(e) {
                    if (!this.hasAttribute('target')) return;

                    const originalHTML = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Menyiapkan...';
                    this.classList.add('opacity-75', 'cursor-not-allowed');

                    setTimeout(() => {
                        this.innerHTML = originalHTML;
                        this.classList.remove('opacity-75', 'cursor-not-allowed');
                    }, 1500);
                });
            }

            // Cek apakah ada radio yang terpilih sebelumnya
            const selectedRadio = document.querySelector('input[name="need_delivery"]:checked');
            if (selectedRadio && selectedRadio.value === 'yes') {
                toggleDeliveryOptions(true);
            }

            // Tooltip untuk badge pembayaran
            const paymentBadges = document.querySelectorAll('[class*="bg-"][class*="text-"]');
            paymentBadges.forEach(badge => {
                if (badge.textContent.includes('cash') || badge.textContent.includes('card') || badge.textContent.includes('wallet')) {
                    badge.setAttribute('title', 'Metode Pembayaran: ' + badge.textContent.trim());
                }
            });
        });
    </script>

    <style>
        /* Custom animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Apply animations to cards */
        .bg-white {
            animation: fadeInUp 0.5s ease-out forwards;
        }

        /* Custom scrollbar for table */
        .overflow-x-auto::-webkit-scrollbar {
            height: 6px;
        }

        .overflow-x-auto::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .overflow-x-auto::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 3px;
        }

        .overflow-x-auto::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        /* Print styles */
        @media print {
            .lg\:w-1\/3,
            .lg\:w-2\/3 .bg-white:nth-child(2),
            .lg\:w-2\/3 .bg-white:last-child .border-b,
            a[href] {
                display: none !important;
            }

            body {
                background: white !important;
            }

            .bg-white {
                box-shadow: none !important;
                border: 1px solid #e5e7eb !important;
            }
        }
    </style>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\LENOVO\tokoroni-app\resources\views/transactions/show.blade.php ENDPATH**/ ?>
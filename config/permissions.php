<?php
// Ma trận quyền: vai trò => danh sách quyền. Đây là nguồn duy nhất, server kiểm tra ở mọi route.
return [
    'customer' => ['order.place'],
    'staff' => ['order.place', 'admin.access', 'orders.manage', 'stock.manage'],
    'admin' => [
        'order.place', 'admin.access', 'orders.manage', 'stock.manage',
        'products.manage', 'reviews.moderate', 'users.manage', 'reports.view', 'audit.view',
    ],
];

<?php
declare(strict_types=1);

function food_menu(): array
{
    return [
        'masala-dosa' => ['name' => 'Masala Dosa', 'category' => 'Breakfast', 'description' => 'Crisp rice crepe, spiced potato, sambar and chutneys.', 'price' => 280, 'type' => 'Vegetarian'],
        'idli-vada' => ['name' => 'Idli & Medu Vada', 'category' => 'Breakfast', 'description' => 'Steamed rice cakes and lentil fritter with sambar.', 'price' => 240, 'type' => 'Vegetarian'],
        'continental-breakfast' => ['name' => 'Continental Breakfast', 'category' => 'Breakfast', 'description' => 'Toast, eggs, grilled tomato, hash brown and coffee or tea.', 'price' => 450, 'type' => 'Contains egg'],
        'poha' => ['name' => 'Indori Poha', 'category' => 'Breakfast', 'description' => 'Flattened rice with peanuts, onion, lemon and sev.', 'price' => 220, 'type' => 'Vegetarian'],
        'tomato-soup' => ['name' => 'Roasted Tomato Basil Soup', 'category' => 'Soups & starters', 'description' => 'Slow-roasted tomatoes, basil and herb croutons.', 'price' => 240, 'type' => 'Vegetarian'],
        'paneer-tikka' => ['name' => 'Tandoori Paneer Tikka', 'category' => 'Soups & starters', 'description' => 'Char-grilled cottage cheese, peppers and mint chutney.', 'price' => 420, 'type' => 'Vegetarian'],
        'chicken-tikka' => ['name' => 'Murgh Tikka', 'category' => 'Soups & starters', 'description' => 'Yogurt-marinated chicken from the tandoor.', 'price' => 520, 'type' => 'Non-vegetarian'],
        'hummus' => ['name' => 'Hummus & Pita', 'category' => 'Soups & starters', 'description' => 'House hummus, warm pita and pickled vegetables.', 'price' => 360, 'type' => 'Vegetarian'],
        'dal-makhani' => ['name' => 'Dal Makhani', 'category' => 'Indian mains', 'description' => 'Slow-cooked black lentils finished with cream.', 'price' => 380, 'type' => 'Vegetarian'],
        'paneer-butter-masala' => ['name' => 'Paneer Butter Masala', 'category' => 'Indian mains', 'description' => 'Cottage cheese in a mild tomato and cashew gravy.', 'price' => 440, 'type' => 'Vegetarian'],
        'seasonal-vegetables' => ['name' => 'Seasonal Garden Vegetables', 'category' => 'Indian mains', 'description' => 'Market vegetables cooked with aromatic spices.', 'price' => 390, 'type' => 'Vegetarian'],
        'butter-chicken' => ['name' => 'Butter Chicken', 'category' => 'Indian mains', 'description' => 'Tandoori chicken in a creamy tomato gravy.', 'price' => 620, 'type' => 'Non-vegetarian'],
        'chicken-curry' => ['name' => 'Coastal Chicken Curry', 'category' => 'Indian mains', 'description' => 'Chicken simmered with coconut, curry leaves and spices.', 'price' => 590, 'type' => 'Non-vegetarian'],
        'vegetable-biryani' => ['name' => 'Vegetable Dum Biryani', 'category' => 'Indian mains', 'description' => 'Basmati rice, seasonal vegetables, raita and salan.', 'price' => 440, 'type' => 'Vegetarian'],
        'chicken-biryani' => ['name' => 'Chicken Dum Biryani', 'category' => 'Indian mains', 'description' => 'Fragrant basmati rice with chicken, raita and salan.', 'price' => 560, 'type' => 'Non-vegetarian'],
        'alfredo-pasta' => ['name' => 'Penne Alfredo', 'category' => 'Continental & Asian', 'description' => 'Creamy parmesan sauce, herbs and garlic bread.', 'price' => 480, 'type' => 'Vegetarian'],
        'grilled-sandwich' => ['name' => 'Grilled Club Sandwich', 'category' => 'Continental & Asian', 'description' => 'Toasted triple-decker sandwich with fries.', 'price' => 460, 'type' => 'Contains egg'],
        'vegetable-noodles' => ['name' => 'Wok-Tossed Vegetable Noodles', 'category' => 'Continental & Asian', 'description' => 'Noodles, crisp vegetables and light soy seasoning.', 'price' => 420, 'type' => 'Vegetarian'],
        'chicken-stir-fry' => ['name' => 'Ginger Chicken Stir-fry', 'category' => 'Continental & Asian', 'description' => 'Wok-fried chicken, vegetables and steamed rice.', 'price' => 590, 'type' => 'Non-vegetarian'],
        'gulab-jamun' => ['name' => 'Gulab Jamun', 'category' => 'Desserts', 'description' => 'Two warm milk dumplings with saffron syrup.', 'price' => 220, 'type' => 'Vegetarian'],
        'chocolate-brownie' => ['name' => 'Warm Chocolate Brownie', 'category' => 'Desserts', 'description' => 'Chocolate brownie served with vanilla ice cream.', 'price' => 320, 'type' => 'Vegetarian'],
        'fruit-platter' => ['name' => 'Seasonal Fruit Platter', 'category' => 'Desserts', 'description' => 'Freshly cut seasonal fruit.', 'price' => 280, 'type' => 'Vegan'],
        'masala-chai' => ['name' => 'Masala Chai', 'category' => 'Beverages', 'description' => 'Freshly brewed Indian spiced tea.', 'price' => 120, 'type' => 'Vegetarian'],
        'filter-coffee' => ['name' => 'South Indian Filter Coffee', 'category' => 'Beverages', 'description' => 'Freshly brewed coffee with milk.', 'price' => 150, 'type' => 'Vegetarian'],
        'fresh-lime-soda' => ['name' => 'Fresh Lime Soda', 'category' => 'Beverages', 'description' => 'Fresh lime, soda and your choice of sweet or salted.', 'price' => 180, 'type' => 'Vegan'],
    ];
}

function food_order_action(PDO $pdo, int $orderId, string $action, string $method, int $actorId): ?string
{
    $methods = ['cash', 'upi', 'card', 'bank_transfer'];

    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT status, payment_status FROM food_orders WHERE id=? FOR UPDATE');
        $st->execute([$orderId]);
        $order = $st->fetch();
        if (!$order) {
            $pdo->rollBack();
            return 'Food order not found.';
        }

        if ($action === 'prepare' && $order['status'] === 'pending') {
            $pdo->prepare("UPDATE food_orders SET status='preparing' WHERE id=?")->execute([$orderId]);
        } elseif ($action === 'ready' && $order['status'] === 'preparing') {
            $pdo->prepare("UPDATE food_orders SET status='ready' WHERE id=?")->execute([$orderId]);
        } elseif ($action === 'deliver' && $order['status'] === 'ready') {
            $pdo->prepare("UPDATE food_orders SET status='delivered' WHERE id=?")->execute([$orderId]);
        } elseif ($action === 'cancel' && $order['status'] === 'pending' && $order['payment_status'] === 'unpaid') {
            $pdo->prepare("UPDATE food_orders SET status='cancelled' WHERE id=?")->execute([$orderId]);
        } elseif ($action === 'pay' && $order['status'] !== 'cancelled' && $order['payment_status'] === 'unpaid') {
            if (!in_array($method, $methods, true)) {
                $pdo->rollBack();
                return 'Choose a supported payment method.';
            }
            $pdo->prepare(
                "UPDATE food_orders SET payment_status='paid', payment_method=?, paid_at=NOW(), paid_by=? WHERE id=?"
            )->execute([$method, $actorId, $orderId]);
        } else {
            $pdo->rollBack();
            return 'This food order can no longer be updated in that way.';
        }

        $pdo->commit();
        return null;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Food order operation failed: ' . $e->getMessage());
        return 'The food order could not be updated. Please try again.';
    }
}

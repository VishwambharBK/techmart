// Cart functionality
$(document).ready(function() {
    // Update cart on page load
    updateCart();
    
    // Setup mini cart hover
    const cartIcon = $('.cart-icon');
    const miniCart = $('.mini-cart');
    
    let hoverTimeout;
    
    cartIcon.hover(
        function() {
            clearTimeout(hoverTimeout);
            updateCart();
            miniCart.removeClass('hidden');
        },
        function() {
            hoverTimeout = setTimeout(function() {
                miniCart.addClass('hidden');
            }, 200);
        }
    );
    
    miniCart.hover(
        function() {
            clearTimeout(hoverTimeout);
        },
        function() {
            miniCart.addClass('hidden');
        }
    );
});

// Add item to cart
function addToCart(productId, quantity = 1) {
    $.ajax({
        url: '/techmart/ajax/cart_handler.php',
        type: 'POST',
        data: {
            action: 'add',
            product_id: productId,
            quantity: quantity
        },
        success: function(response) {
            try {
                response = typeof response === 'string' ? JSON.parse(response) : response;
                if (response.success) {
                    showNotification('Product added to cart', 'success');
                    updateCart();
                } else {
                    showNotification(response.message || 'Failed to add product', 'error');
                }
            } catch (e) {
                showNotification('Error processing server response', 'error');
            }
        },
        error: function() {
            showNotification('Error adding product to cart', 'error');
        }
    });
}

// Update cart item quantity
function updateCartItem(productId, quantity) {
    if (quantity < 0) return;
    
    $.ajax({
        url: '/techmart/ajax/cart_handler.php',
        type: 'POST',
        data: {
            action: 'update',
            product_id: productId,
            quantity: quantity
        },
        success: function(response) {
            try {
                response = typeof response === 'string' ? JSON.parse(response) : response;
                if (response.success) {
                    updateCart();
                    showNotification('Cart updated', 'success');
                    
                    // Reload page if on cart page
                    if (window.location.pathname.includes('cart.php')) {
                        location.reload();
                    }
                } else {
                    showNotification(response.message || 'Failed to update cart', 'error');
                    updateCart();
                }
            } catch (e) {
                showNotification('Error processing server response', 'error');
                updateCart();
            }
        },
        error: function() {
            showNotification('Error updating cart', 'error');
            updateCart();
        }
    });
}

// Remove item from cart
function removeFromCart(productId) {
    $.ajax({
        url: '/techmart/ajax/cart_handler.php',
        type: 'POST',
        data: {
            action: 'update',
            product_id: productId,
            quantity: 0
        },
        success: function(response) {
            try {
                response = typeof response === 'string' ? JSON.parse(response) : response;
                if (response.success) {
                    // Remove item from cart page if present
                    if (window.location.pathname.includes('cart.php')) {
                        location.reload();
                    }
                    const itemRow = $(`tr:has(button[onclick="removeFromCart(${productId})"])`).first();
                    itemRow.fadeOut(300, function() {
                        $(this).remove();
                        // Check if cart is empty
                        if ($('.cart-items-table tbody tr').length === 0) {
                            $('.cart-items').fadeOut(300, function() {
                                $('.cart-empty').fadeIn(300);
                            });
                        }
                        // Update cart totals
                        if (response.cart && response.cart.total !== undefined) {
                            $('.cart-total').fadeOut(200, function() {
                                $(this).text(`₹${response.cart.total.toFixed(2)}`).fadeIn(200);
                            });
                        }
                    });
                }

                // Remove item from mini cart
                const miniCartItem = $(`.mini-cart-items div:has(button[onclick="updateCartItem(${productId})"])`).first();
                if (miniCartItem.length) {
                    miniCartItem.fadeOut(300, function() {
                        $(this).remove();
                        // Update mini cart if empty
                        if ($('.mini-cart-items > div').length === 0) {
                            $('.mini-cart-items').html('<p class="text-gray-500 text-center py-4">Your cart is empty</p>');
                        }
                    });
                }

                // Update cart count and total immediately
                if (response.cart) {
                    $('.cart-count').text(response.cart.count || 0);
                    $('.mini-cart-total').fadeOut(200, function() {
                        $(this).text(`₹${response.cart.total.toFixed(2)}`).fadeIn(200);
                    });
                }

                showNotification('Item removed from cart', 'success');
            } catch (e) {
                console.error('Error processing response:', e);
                showNotification('Error processing server response', 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Ajax error:', status, error);
            showNotification('Error removing item from cart', 'error');
        }
    });
}

// Clear cart
function clearCart() {
    $.ajax({
        url: '/techmart/ajax/cart_handler.php',
        type: 'POST',
        data: {
            action: 'clear'
        },
        success: function(response) {
            try {
                response = typeof response === 'string' ? JSON.parse(response) : response;
                if (response.success) {
                    updateCart();
                    showNotification('Cart cleared', 'success');
                    
                    // Reload page if on cart page
                    if (window.location.pathname.includes('cart.php')) {
                        location.reload();
                    }
                } else {
                    showNotification('Failed to clear cart', 'error');
                }
            } catch (e) {
                showNotification('Error processing server response', 'error');
            }
        },
        error: function() {
            showNotification('Error clearing cart', 'error');
        }
    });
}

// Update cart
function updateCart() {
    $.ajax({
        url: '/techmart/ajax/cart_handler.php',
        type: 'POST',
        data: {
            action: 'get'
        },
        success: function(response) {
            try {
                response = typeof response === 'string' ? JSON.parse(response) : response;
                if (response.success) {
                    const cart = response.cart;
                    
                    // Update cart count
                    $('.cart-count').text(cart.count);
                    
                    // Update mini cart
                    const miniCartItems = $('.mini-cart-items');
                    miniCartItems.empty();
                    
                    if (cart.items && cart.items.length > 0) {
                        // Sort items by most recently added
                        const sortedItems = [...cart.items].reverse().slice(0, 5);
                        
                        sortedItems.forEach(function(item) {
                            const itemElement = $(`
                                <div class="py-4 flex items-center transform transition-transform duration-200 hover:scale-105">
                                    <img src="${item.image_url}" alt="${item.name}" class="w-16 h-16 object-cover rounded shadow-sm">
                                    <div class="ml-4 flex-1">
                                        <h4 class="text-sm font-medium text-gray-800 hover:text-blue-600">${item.name}</h4>
                                        <p class="text-sm text-gray-600">₹${item.price.toFixed(2)} × ${item.quantity}</p>
                                        <div class="flex items-center mt-1">
                                            <button onclick="updateCartItem(${item.id}, ${item.quantity - 1})" class="text-gray-500 hover:text-blue-600">-</button>
                                            <span class="mx-2 text-sm">${item.quantity}</span>
                                            <button onclick="updateCartItem(${item.id}, ${item.quantity + 1})" class="text-gray-500 hover:text-blue-600">+</button>
                                        </div>
                                    </div>
                                    <span class="text-sm font-medium text-gray-800">₹${item.subtotal.toFixed(2)}</span>
                                </div>
                            `);
                            
                            // Add hover animation
                            itemElement.hover(
                                function() { $(this).addClass('bg-gray-50'); },
                                function() { $(this).removeClass('bg-gray-50'); }
                            );
                            
                            miniCartItems.append(itemElement);
                        });
                        
                        if (cart.items.length > 5) {
                            miniCartItems.append(`<p class="text-sm text-gray-500 text-center mt-2">+${cart.items.length - 5} more items</p>`);
                        }
                    } else {
                        miniCartItems.append('<p class="text-gray-500 text-center py-4">Your cart is empty</p>');
                    }
                    
                    // Update total with animation
                    const totalElement = $('.mini-cart-total');
                    totalElement.fadeOut(200, function() {
                        $(this).text(`₹${cart.total.toFixed(2)}`).fadeIn(200);
                    });
                    
                } else {
                    showNotification(response.message || 'Failed to get cart items', 'error');
                }
            } catch (e) {
                showNotification('Error processing server response', 'error');
            }
        },
        error: function() {
            showNotification('Error getting cart items', 'error');
        }
    });
}

// Update cart display
function updateCartDisplay(cart) {
    // Update cart count
    $('.cart-count').text(cart.count || 0);
    
    // Update mini cart
    const miniCartItems = $('.mini-cart-items');
    const miniCartTotal = $('.mini-cart-total');
    
    miniCartItems.empty();
    
    if (cart.items && cart.items.length > 0) {
        cart.items.forEach(function(item) {
            const itemHtml = `
                <div class="flex items-center py-2 border-b">
                    <img src="${item.image_url}" alt="${item.name}" class="w-12 h-12 object-cover rounded">
                    <div class="ml-3 flex-grow">
                        <h4 class="text-sm font-medium text-gray-800">${item.name}</h4>
                        <div class="flex items-center justify-between mt-1">
                            <div class="text-sm text-gray-600">
                                ${item.quantity} × ₹${item.price.toFixed(2)}
                            </div>
                            <button onclick="removeFromCart(${item.id})" class="text-red-500 hover:text-red-700">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
            miniCartItems.append(itemHtml);
        });
        
        miniCartTotal.html(`Total: ₹${cart.total.toFixed(2)}`);
        
        // Update cart page if it exists
        if (window.location.pathname.includes('cart.php')) {
            $('.cart-empty').addClass('hidden');
            $('.cart-items').removeClass('hidden');
            $('.cart-total').text(`₹${cart.total.toFixed(2)}`);
        }
    } else {
        miniCartItems.html('<div class="py-8 text-center text-gray-500">Your cart is empty</div>');
        miniCartTotal.html('Total: ₹0.00');
        
        // Update cart page if it exists
        if (window.location.pathname.includes('cart.php')) {
            $('.cart-empty').removeClass('hidden');
            $('.cart-items').addClass('hidden');
        }
    }
}

// Show notification
function showNotification(message, type = 'success') {
    const notification = $(`
        <div class="notification ${type} transform translate-x-full">
            <div class="px-4 py-3 rounded-lg shadow-lg ${type === 'success' ? 'bg-green-500' : 'bg-red-500'} text-white">
                ${message}
            </div>
        </div>
    `).appendTo('#notifications-container');
    
    // Animate in
    setTimeout(() => {
        notification.removeClass('translate-x-full');
    }, 100);
    
    // Remove after delay
    setTimeout(() => {
        notification.addClass('translate-x-full');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 3000);
}

document.addEventListener('DOMContentLoaded', () => {
    const cartForms = document.querySelectorAll('form[action*="user/cart.php"]');
    const cartIcon = document.querySelector('a[href*="user/cart.php"]');
    let cartBadge = cartIcon ? cartIcon.querySelector('.cart-count') : null;

    cartForms.forEach(form => {
        // Only target "add_to_cart" forms
        if (!form.querySelector('input[name="add_to_cart"]')) return;

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = form.querySelector('button[type="submit"]');
            if(submitBtn && submitBtn.disabled) return;

            // Optional: change button state
            const originalHTML = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
            submitBtn.disabled = true;

            // Submit via fetch to avoid page reload
            const formData = new FormData(form);
            fetch(form.action, {
                method: 'POST',
                body: formData,
            }).then(() => {
                // Restore button
                submitBtn.innerHTML = originalHTML;
                submitBtn.disabled = false;

                // Increment cart badge immediately
                if (cartBadge) {
                    cartBadge.textContent = parseInt(cartBadge.textContent || 0) + 1;
                } else if (cartIcon) {
                    cartBadge = document.createElement('span');
                    cartBadge.className = 'cart-count';
                    cartBadge.textContent = '1';
                    cartIcon.appendChild(cartBadge);
                }
            }).catch(err => {
                console.error(err);
                submitBtn.innerHTML = originalHTML;
                submitBtn.disabled = false;
            });

            // Find the closest product image
            let productContainer = form.closest('.product-card, .product-container, .product-detail, .deal-card');
            let productImg = productContainer ? productContainer.querySelector('img') : null;

            if (productImg && cartIcon) {
                flyToCart(productImg, cartIcon);
            }
        });
    });

    function flyToCart(imgElement, cartElement) {
        // Create flying wrapper
        const wrapper = document.createElement('div');
        wrapper.classList.add('flying-cart-wrapper');

        // Create flying image
        const flyingImg = document.createElement('img');
        flyingImg.src = imgElement.src;
        flyingImg.classList.add('flying-cart-item');

        const startRect = imgElement.getBoundingClientRect();
        const endRect = cartElement.getBoundingClientRect();

        // Calculate centers
        const startX = startRect.left + startRect.width / 2;
        const startY = startRect.top + startRect.height / 2;
        
        const endX = endRect.left + endRect.width / 2;
        const endY = endRect.top + endRect.height / 2;

        // Set CSS variables for animation
        wrapper.style.setProperty('--start-x', `${startX}px`);
        wrapper.style.setProperty('--start-y', `${startY}px`);
        wrapper.style.setProperty('--end-x', `${endX}px`);
        wrapper.style.setProperty('--end-y', `${endY}px`);

        wrapper.appendChild(flyingImg);
        document.body.appendChild(wrapper);

        // Ensure cart element can be relative for sparkle
        if (window.getComputedStyle(cartElement).position === 'static') {
            cartElement.style.position = 'relative';
        }

        // Wait for animation to finish
        setTimeout(() => {
            wrapper.remove();
            
            // Add bounce to cart
            cartElement.classList.add('cart-bounce');
            setTimeout(() => cartElement.classList.remove('cart-bounce'), 400);

            // Add glow/sparkle
            const sparkle = document.createElement('div');
            sparkle.classList.add('cart-sparkle');
            cartElement.appendChild(sparkle);
            setTimeout(() => sparkle.remove(), 600);

            // Animate badge
            if(cartBadge) {
                cartBadge.classList.add('badge-pop');
                setTimeout(() => cartBadge.classList.remove('badge-pop'), 300);
            }
        }, 800); // 800ms duration (matches CSS)
    }
});

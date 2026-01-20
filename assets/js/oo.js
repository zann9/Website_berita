 // Wakanda Graph - Main JavaScript File
// Handles dark mode, mobile menu, search, lazy loading, animations, and more

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all features
    initDarkMode();
    initMobileMenu();
    initSearch();
    initLazyLoading();
    initScrollAnimations();
    initPushNotifications();
    initSocialSharing();
    initFormValidation();
    initReadingTracker();
});

// Dark Mode Toggle
function initDarkMode() {
    const darkModeToggle = document.getElementById('dark-mode-toggle');
    const body = document.body;

    // Check for saved theme preference or default to light mode
    const savedTheme = localStorage.getItem('wakanda-theme') || 'light';
    body.classList.toggle('dark-mode', savedTheme === 'dark');

    if (darkModeToggle) {
        darkModeToggle.addEventListener('click', function() {
            body.classList.toggle('dark-mode');
            const isDark = body.classList.contains('dark-mode');
            localStorage.setItem('wakanda-theme', isDark ? 'dark' : 'light');

            // Update toggle icon
            const icon = this.querySelector('i');
            if (icon) {
                icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
            }
        });
    }
}

// Mobile Menu
function initMobileMenu() {
    const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
    const mobileMenu = document.getElementById('mobile-menu');
    const body = document.body;

    if (mobileMenuToggle && mobileMenu) {
        mobileMenuToggle.addEventListener('click', function() {
            mobileMenu.classList.toggle('active');
            body.classList.toggle('mobile-menu-open');

            // Update toggle icon
            const icon = this.querySelector('i');
            if (icon) {
                icon.className = mobileMenu.classList.contains('active') ? 'fas fa-times' : 'fas fa-bars';
            }
        });

        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!mobileMenu.contains(e.target) && !mobileMenuToggle.contains(e.target)) {
                mobileMenu.classList.remove('active');
                body.classList.remove('mobile-menu-open');
            }
        });
    }
}

// Live AJAX Search with Debouncing
function initSearch() {
    const searchInput = document.getElementById('search-input');
    const searchResults = document.getElementById('search-results');
    let searchTimeout;

    if (searchInput && searchResults) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value.trim();

            if (query.length < 2) {
                searchResults.innerHTML = '';
                searchResults.style.display = 'none';
                return;
            }

            searchTimeout = setTimeout(() => {
                performSearch(query);
            }, 300); // Debounce for 300ms
        });

        // Hide results when clicking outside
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.style.display = 'none';
            }
        });
    }
}

function performSearch(query) {
    const searchResults = document.getElementById('search-results');

    fetch(`ajax/search.php?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.results.length > 0) {
                let html = '<ul>';
                data.results.forEach(result => {
                    html += `
                        <li>
                            <a href="article.php?slug=${result.slug}">
                                <h4>${highlightQuery(result.title, query)}</h4>
                                <p>${highlightQuery(result.excerpt, query)}</p>
                            </a>
                        </li>
                    `;
                });
                html += '</ul>';
                searchResults.innerHTML = html;
                searchResults.style.display = 'block';
            } else {
                searchResults.innerHTML = '<p>No results found</p>';
                searchResults.style.display = 'block';
            }
        })
        .catch(error => {
            console.error('Search error:', error);
            searchResults.innerHTML = '<p>Search temporarily unavailable</p>';
            searchResults.style.display = 'block';
        });
}

function highlightQuery(text, query) {
    if (!query) return text;
    const regex = new RegExp(`(${query})`, 'gi');
    return text.replace(regex, '<mark>$1</mark>');
}

// Lazy Loading Images
function initLazyLoading() {
    const lazyImages = document.querySelectorAll('img[data-src]');

    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    imageObserver.unobserve(img);
                }
            });
        });

        lazyImages.forEach(img => imageObserver.observe(img));
    } else {
        // Fallback for older browsers
        lazyImages.forEach(img => {
            img.src = img.dataset.src;
        });
    }
}

// Scroll Animations
function initScrollAnimations() {
    const animatedElements = document.querySelectorAll('.animate-on-scroll');

    if ('IntersectionObserver' in window) {
        const animationObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animated');
                }
            });
        }, { threshold: 0.1 });

        animatedElements.forEach(el => animationObserver.observe(el));
    }
}

// Push Notifications (OneSignal)
function initPushNotifications() {
    if (typeof OneSignal !== 'undefined') {
        OneSignal.push(function() {
            OneSignal.init({
                appId: "your-onesignal-app-id", // Replace with actual app ID
                safari_web_id: "your-safari-web-id", // Replace with actual Safari web ID
                notifyButton: {
                    enable: true,
                },
                allowLocalhostAsSecureOrigin: true, // For development
            });
        });
    }
}

// Social Media Sharing
function initSocialSharing() {
    const shareButtons = document.querySelectorAll('.share-btn');

    shareButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const platform = this.dataset.platform;
            const url = encodeURIComponent(window.location.href);
            const title = encodeURIComponent(document.title);

            let shareUrl;

            switch (platform) {
                case 'facebook':
                    shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${url}`;
                    break;
                case 'twitter':
                    shareUrl = `https://twitter.com/intent/tweet?url=${url}&text=${title}`;
                    break;
                case 'linkedin':
                    shareUrl = `https://www.linkedin.com/sharing/share-offsite/?url=${url}`;
                    break;
                case 'whatsapp':
                    shareUrl = `https://wa.me/?text=${title}%20${url}`;
                    break;
                default:
                    return;
            }

            window.open(shareUrl, '_blank', 'width=600,height=400');
        });
    });
}

// Form Validation
function initFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');

    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
    });
}

function validateForm(form) {
    let isValid = true;
    const requiredFields = form.querySelectorAll('[required]');

    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            showFieldError(field, 'This field is required');
            isValid = false;
        } else {
            clearFieldError(field);
        }
    });

    // Email validation
    const emailFields = form.querySelectorAll('input[type="email"]');
    emailFields.forEach(field => {
        if (field.value && !isValidEmail(field.value)) {
            showFieldError(field, 'Please enter a valid email address');
            isValid = false;
        }
    });

    return isValid;
}

function showFieldError(field, message) {
    clearFieldError(field);
    field.classList.add('error');
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.textContent = message;
    field.parentNode.insertBefore(errorDiv, field.nextSibling);
}

function clearFieldError(field) {
    field.classList.remove('error');
    const errorDiv = field.parentNode.querySelector('.field-error');
    if (errorDiv) {
        errorDiv.remove();
    }
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Reading Progress Tracker
function initReadingTracker() {
    const articleContent = document.querySelector('.article-content');
    if (!articleContent || !isLoggedIn) return;

    let readingTime = 0;
    let lastTrackedTime = Date.now();

    // Calculate reading time based on word count
    const text = articleContent.textContent;
    const wordCount = text.split(/\s+/).length;
    const wordsPerMinute = 200; // Average reading speed
    const estimatedReadingTime = Math.ceil(wordCount / wordsPerMinute);

    // Track reading progress
    const trackReading = () => {
        const now = Date.now();
        const timeSpent = (now - lastTrackedTime) / 1000; // in seconds

        if (timeSpent > 5) { // Only track if more than 5 seconds
            readingTime += timeSpent;

            // Send progress to server every 30 seconds
            if (readingTime % 30 < 5) {
                sendReadingProgress(readingTime);
            }
        }

        lastTrackedTime = now;
    };

    // Track reading on scroll and visibility change
    window.addEventListener('scroll', throttle(trackReading, 1000));
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            sendReadingProgress(readingTime);
        }
    });

    // Send final progress when leaving page
    window.addEventListener('beforeunload', () => {
        sendReadingProgress(readingTime);
    });
}

function sendReadingProgress(duration) {
    const postId = getPostIdFromUrl();
    if (!postId) return;

    fetch('ajax/track_reading.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            post_id: postId,
            duration: Math.floor(duration)
        })
    }).catch(error => console.error('Error tracking reading:', error));
}

function getPostIdFromUrl() {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get('id') || urlParams.get('slug');
}

// Utility Functions
function throttle(func, limit) {
    let inThrottle;
    return function() {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

function isLoggedIn() {
    // Check if user is logged in (you might need to adjust this based on your session handling)
    return document.body.classList.contains('logged-in') || !!document.querySelector('.user-menu');
}

// Smooth Scrolling for Anchor Links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Back to Top Button
const backToTopBtn = document.getElementById('back-to-top');
if (backToTopBtn) {
    window.addEventListener('scroll', () => {
        if (window.pageYOffset > 300) {
            backToTopBtn.style.display = 'block';
        } else {
            backToTopBtn.style.display = 'none';
        }
    });

    backToTopBtn.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
}

// Loading States
function showLoading(element) {
    element.classList.add('loading');
}

function hideLoading(element) {
    element.classList.remove('loading');
}

// Toast Notifications
function showToast(message, type = 'info', duration = 3000) {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas ${getToastIcon(type)}"></i>
            <span>${message}</span>
        </div>
        <button class="toast-close">&times;</button>
    `;

    document.body.appendChild(toast);

    // Show toast
    setTimeout(() => toast.classList.add('show'), 100);

    // Auto hide
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => document.body.removeChild(toast), 300);
    }, duration);

    // Close button
    toast.querySelector('.toast-close').addEventListener('click', () => {
        toast.classList.remove('show');
        setTimeout(() => document.body.removeChild(toast), 300);
    });
}

function getToastIcon(type) {
    switch (type) {
        case 'success': return 'fa-check-circle';
        case 'error': return 'fa-exclamation-circle';
        case 'warning': return 'fa-exclamation-triangle';
        default: return 'fa-info-circle';
    }
}

// Copy to Clipboard
function copyToClipboard(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => {
            showToast('Copied to clipboard!', 'success');
        }).catch(() => {
            fallbackCopyToClipboard(text);
        });
    } else {
        fallbackCopyToClipboard(text);
    }
}

function fallbackCopyToClipboard(text) {
    const textArea = document.createElement('textarea');
    textArea.value = text;
    document.body.appendChild(textArea);
    textArea.select();
    try {
        document.execCommand('copy');
        showToast('Copied to clipboard!', 'success');
    } catch (err) {
        showToast('Failed to copy', 'error');
    }
    document.body.removeChild(textArea);
}

// Make copyToClipboard globally available
window.copyToClipboard = copyToClipboard;

// Infinite Scroll for Posts (optional)
function initInfiniteScroll() {
    const loadMoreBtn = document.getElementById('load-more-posts');
    if (!loadMoreBtn) return;

    let currentPage = 1;
    let isLoading = false;

    loadMoreBtn.addEventListener('click', () => {
        if (isLoading) return;

        isLoading = true;
        showLoading(loadMoreBtn);

        currentPage++;
        loadMorePosts(currentPage);
    });
}

function loadMorePosts(page) {
    const category = getUrlParameter('category');
    const search = getUrlParameter('q');

    let url = `ajax/load_posts.php?page=${page}`;
    if (category) url += `&category=${category}`;
    if (search) url += `&q=${search}`;

    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.posts.length > 0) {
                appendPosts(data.posts);
                hideLoading(document.getElementById('load-more-posts'));

                if (!data.hasMore) {
                    document.getElementById('load-more-posts').style.display = 'none';
                }
            } else {
                document.getElementById('load-more-posts').style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Error loading more posts:', error);
            hideLoading(document.getElementById('load-more-posts'));
        })
        .finally(() => {
            isLoading = false;
        });
}

function appendPosts(posts) {
    const postsContainer = document.querySelector('.posts-grid');
    if (!postsContainer) return;

    posts.forEach(post => {
        const postElement = createPostElement(post);
        postsContainer.appendChild(postElement);
    });
}

function createPostElement(post) {
    const div = document.createElement('div');
    div.className = 'post-card animate-on-scroll';
    div.innerHTML = `
        <div class="post-image">
            <img src="${post.featured_image || 'assets/images/default-post.jpg'}" alt="${post.title}" loading="lazy">
        </div>
        <div class="post-content">
            <h2 class="post-title">
                <a href="article.php?slug=${post.slug}">${post.title}</a>
            </h2>
            <div class="post-meta">
                <span>By ${post.author_name}</span>
                <span>${formatDate(post.created_at)}</span>
            </div>
            <p class="post-excerpt">${post.excerpt}</p>
            <a href="article.php?slug=${post.slug}" class="read-more">Read More</a>
        </div>
    `;
    return div;
}

function getUrlParameter(name) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(name);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

// Initialize infinite scroll if needed
initInfiniteScroll();

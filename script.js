// Enhanced JavaScript for Wedding Website

class WeddingWebsite {
    constructor() {
        this.isPlaying = false;
        this.currentImageIndex = 0;
        this.galleryImages = [];
        this.messages = this.loadMessages();
        this.rsvpData = this.loadRSVPData();
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.startCountdown();
        this.loadInitialData();
        this.setupAnimations();
        this.createFloatingHearts();
    }

    setupEventListeners() {
        // Loading screen
        window.addEventListener('load', () => {
            setTimeout(() => {
                document.getElementById('loadingOverlay').classList.add('fade-out');
            }, 1500);
        });

        // Smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', (e) => {
                e.preventDefault();
                this.smoothScrollTo(anchor.getAttribute('href'));
            });
        });

        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            this.updateNavbar();
            this.revealAnimations();
        });

        // RSVP form
        const rsvpForm = document.getElementById('rsvpForm');
        if (rsvpForm) {
            rsvpForm.addEventListener('submit', (e) => this.handleRSVPSubmission(e));
        }

        // Gallery modal
        this.setupGalleryModal();

        // Music control
        this.setupMusicControl();

        // Copy bank account
        this.setupGiftActions();
    }

    smoothScrollTo(target) {
        const element = document.querySelector(target);
        if (element) {
            const offsetTop = element.offsetTop - 80;
            window.scrollTo({
                top: offsetTop,
                behavior: 'smooth'
            });
        }
    }

    updateNavbar() {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 100) {
            navbar.style.background = 'rgba(0,0,0,0.95)';
            navbar.style.backdropFilter = 'blur(10px)';
        } else {
            navbar.style.background = 'rgba(0,0,0,0.9)';
            navbar.style.backdropFilter = 'none';
        }
    }

    revealAnimations() {
        const elements = document.querySelectorAll('.couple-card, .event-card, .timeline-item, .gallery-item');
        elements.forEach(element => {
            if (this.isInViewport(element) && !element.classList.contains('fade-in-up')) {
                element.classList.add('fade-in-up');
            }
        });
    }

    isInViewport(element) {
        const rect = element.getBoundingClientRect();
        return (
            rect.top >= 0 &&
            rect.left >= 0 &&
            rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
            rect.right <= (window.innerWidth || document.documentElement.clientWidth)
        );
    }

    setupAnimations() {
        // Typewriter effect for main title
        const mainTitle = document.querySelector('.landing-content h1');
        if (mainTitle) {
            setTimeout(() => {
                mainTitle.classList.add('typewriter');
            }, 2000);
        }

        // Parallax effect for landing section
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const landingSection = document.querySelector('.landing-section');
            if (landingSection) {
                landingSection.style.transform = `translateY(${scrolled * 0.5}px)`;
            }
        });
    }

    startCountdown() {
        const weddingDate = new Date('2025-07-15 08:00:00').getTime();
        
        // Add countdown section after save the date
        const saveSection = document.querySelector('.section[style*="background: var(--primary-color)"]');
        if (saveSection && !document.querySelector('.countdown-container')) {
            const countdownHTML = `
                <div class="countdown-container">
                    <div class="countdown-item">
                        <span class="countdown-number" id="days">0</span>
                        <span class="countdown-label">Hari</span>
                    </div>
                    <div class="countdown-item">
                        <span class="countdown-number" id="hours">0</span>
                        <span class="countdown-label">Jam</span>
                    </div>
                    <div class="countdown-item">
                        <span class="countdown-number" id="minutes">0</span>
                        <span class="countdown-label">Menit</span>
                    </div>
                    <div class="countdown-item">
                        <span class="countdown-number" id="seconds">0</span>
                        <span class="countdown-label">Detik</span>
                    </div>
                </div>
            `;
            saveSection.querySelector('.container').insertAdjacentHTML('beforeend', countdownHTML);
        }

        const updateCountdown = () => {
            const now = new Date().getTime();
            const distance = weddingDate - now;

            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            const daysEl = document.getElementById('days');
            const hoursEl = document.getElementById('hours');
            const minutesEl = document.getElementById('minutes');
            const secondsEl = document.getElementById('seconds');

            if (daysEl) daysEl.textContent = days;
            if (hoursEl) hoursEl.textContent = hours;
            if (minutesEl) minutesEl.textContent = minutes;
            if (secondsEl) secondsEl.textContent = seconds;

            if (distance < 0) {
                document.querySelector('.countdown-container').innerHTML = 
                    '<div class="countdown-item"><span class="countdown-number">🎉</span><span class="countdown-label">Hari Bahagia!</span></div>';
            }
        };

        updateCountdown();
        setInterval(updateCountdown, 1000);
    }

    createFloatingHearts() {
        const createHeart = () => {
            const heart = document.createElement('div');
            heart.innerHTML = '💖';
            heart.className = 'heart';
            heart.style.left = Math.random() * 100 + '%';
            heart.style.animationDuration = (Math.random() * 3 + 2) + 's';
            heart.style.opacity = Math.random() * 0.5 + 0.3;

            document.body.appendChild(heart);

            setTimeout(() => {
                heart.remove();
            }, 8000);
        };

        // Create hearts periodically
        setInterval(createHeart, 3000);
        
        // Create initial hearts
        for (let i = 0; i < 3; i++) {
            setTimeout(createHeart, i * 1000);
        }
    }

    setupGalleryModal() {
        // Create modal HTML if it doesn't exist
        if (!document.querySelector('.modal-overlay')) {
            const modalHTML = `
                <div class="modal-overlay" id="galleryModal">
                    <div class="modal-content">
                        <button class="modal-close" onclick="wedding.closeGalleryModal()">&times;</button>
                        <button class="modal-nav prev" onclick="wedding.previousImage()">&#8249;</button>
                        <img src="" alt="Gallery Image" id="modalImage">
                        <button class="modal-nav next" onclick="wedding.nextImage()">&#8250;</button>
                    </div>
                </div>
            `;
            document.body.insertAdjacentHTML('beforeend', modalHTML);
        }

        // Add click event to gallery items
        document.querySelectorAll('.gallery-item').forEach((item, index) => {
            item.addEventListener('click', () => this.openGalleryModal(index));
        });
    }

    openGalleryModal(index) {
        this.currentImageIndex = index;
        const modal = document.getElementById('galleryModal');
        const modalImage = document.getElementById('modalImage');
        
        // For demo purposes, we'll use placeholder images
        const placeholderImages = [
            'https://via.placeholder.com/800x600/d4af37/ffffff?text=Photo+1',
            'https://via.placeholder.com/800x600/8b7355/ffffff?text=Photo+2',
            'https://via.placeholder.com/800x600/d4af37/ffffff?text=Photo+3',
            'https://via.placeholder.com/800x600/8b7355/ffffff?text=Photo+4',
            'https://via.placeholder.com/800x600/d4af37/ffffff?text=Photo+5',
            'https://via.placeholder.com/800x600/8b7355/ffffff?text=Photo+6'
        ];
        
        modalImage.src = placeholderImages[index];
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    closeGalleryModal() {
        const modal = document.getElementById('galleryModal');
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }

    previousImage() {
        this.currentImageIndex = this.currentImageIndex > 0 ? this.currentImageIndex - 1 : 5;
        this.openGalleryModal(this.currentImageIndex);
    }

    nextImage() {
        this.currentImageIndex = this.currentImageIndex < 5 ? this.currentImageIndex + 1 : 0;
        this.openGalleryModal(this.currentImageIndex);
    }

    setupMusicControl() {
        // Create music control button
        if (!document.querySelector('.music-control')) {
            const musicButton = document.createElement('button');
            musicButton.className = 'music-control';
            musicButton.innerHTML = '<i class="fas fa-music"></i>';
            musicButton.title = 'Play/Pause Music';
            musicButton.addEventListener('click', () => this.toggleMusic());
            document.body.appendChild(musicButton);
        }
    }

    toggleMusic() {
        const button = document.querySelector('.music-control');
        if (this.isPlaying) {
            button.innerHTML = '<i class="fas fa-music"></i>';
            button.classList.remove('playing');
            this.isPlaying = false;
            // Add your audio pause logic here
        } else {
            button.innerHTML = '<i class="fas fa-pause"></i>';
            button.classList.add('playing');
            this.isPlaying = true;
            // Add your audio play logic here
        }
    }

    setupGiftActions() {
        // Enhanced gift info with copy functionality
        window.showGiftInfo = () => {
            const giftModal = document.createElement('div');
            giftModal.className = 'gift-modal';
            giftModal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.8);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 2000;
                animation: fadeIn 0.3s ease;
            `;

            giftModal.innerHTML = `
                <div style="background: white; padding: 2rem; border-radius: 15px; max-width: 500px; width: 90%; text-align: center;">
                    <h3 style="color: var(--primary-color); margin-bottom: 1.5rem;">💝 Wedding Gift</h3>
                    <p style="margin-bottom: 2rem; color: #666;">Doa restu Bapak/Ibu adalah hadiah terbaik bagi kami. Namun jika ingin memberi hadiah:</p>
                    
                    <div style="text-align: left; margin-bottom: 1.5rem;">
                        <h4 style="color: var(--primary-color); margin-bottom: 1rem;">🏦 Transfer Bank:</h4>
                        <div style="background: #f8f8f8; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                            <strong>BCA: 1234567890</strong><br>
                            <small>a.n. Amir Hakim Prasetyo</small>
                            <button onclick="wedding.copyToClipboard('1234567890')" style="float: right; background: var(--primary-color); color: white; border: none; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem;">Copy</button>
                        </div>
                        <div style="background: #f8f8f8; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                            <strong>BNI: 0987654321</strong><br>
                            <small>a.n. Sari Dewi Permatasari</small>
                            <button onclick="wedding.copyToClipboard('0987654321')" style="float: right; background: var(--primary-color); color: white; border: none; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem;">Copy</button>
                        </div>
                        
                        <h4 style="color: var(--primary-color); margin-bottom: 1rem;">📱 E-Wallet:</h4>
                        <div style="background: #f8f8f8; padding: 1rem; border-radius: 8px;">
                            <strong>081234567890</strong><br>
                            <small>OVO / GoPay / DANA</small>
                            <button onclick="wedding.copyToClipboard('081234567890')" style="float: right; background: var(--primary-color); color: white; border: none; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem;">Copy</button>
                        </div>
                    </div>
                    
                    <p style="font-size: 0.9rem; color: #666; margin-bottom: 1.5rem;">Terima kasih atas perhatian dan doa restu Bapak/Ibu 🙏</p>
                    <button onclick="this.closest('.gift-modal').remove()" style="background: var(--primary-color); color: white; border: none; padding: 0.75rem 2rem; border-radius: 25px;">Tutup</button>
                </div>
            `;

            document.body.appendChild(giftModal);
            document.body.style.overflow = 'hidden';

            giftModal.addEventListener('click', (e) => {
                if (e.target === giftModal) {
                    giftModal.remove();
                    document.body.style.overflow = '';
                }
            });
        };
    }

    copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            this.showNotification('Berhasil disalin ke clipboard!', 'success');
        }).catch(() => {
            this.showNotification('Gagal menyalin. Silakan salin manual.', 'error');
        });
    }

    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'success' ? '#4CAF50' : type === 'error' ? '#f44336' : '#2196F3'};
            color: white;
            padding: 1rem 2rem;
            border-radius: 5px;
            z-index: 3000;
            animation: slideInRight 0.3s ease;
        `;
        notification.textContent = message;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.animation = 'slideOutRight 0.3s ease forwards';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }

    handleRSVPSubmission(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const name = e.target.querySelector('input[type="text"]').value;
        const message = e.target.querySelector('textarea').value;
        const attendance = e.target.querySelector('select').value;
        const count = e.target.querySelector('input[type="number"]').value || 1;
        
        if (!name || !message || !attendance) {
            this.showNotification('Mohon lengkapi semua field!', 'error');
            return;
        }

        // Create message object
        const messageData = {
            id: Date.now(),
            name: name,
            message: message,
            attendance: attendance,
            count: parseInt(count),
            date: new Date().toLocaleDateString('id-ID')
        };

        // Save to messages
        this.messages.unshift(messageData);
        this.saveMessages();
        
        // Update RSVP statistics
        this.updateRSVPStats(attendance);
        
        // Show success message
        this.showNotification('Terima kasih! Ucapan Anda telah terkirim.', 'success');
        
        // Reset form
        e.target.reset();
        
        // Display new message
        this.displayMessages();
    }

    updateRSVPStats(attendance) {
        const totalComments = document.getElementById('totalComments');
        const totalAttending = document.getElementById('totalAttending');
        const totalNotAttending = document.getElementById('totalNotAttending');
        const totalMaybe = document.getElementById('totalMaybe');
        
        // Increment total comments
        if (totalComments) {
            totalComments.textContent = parseInt(totalComments.textContent) + 1;
        }
        
        // Increment specific attendance
        switch(attendance) {
            case 'hadir':
                if (totalAttending) {
                    totalAttending.textContent = parseInt(totalAttending.textContent) + 1;
                }
                break;
            case 'tidak-hadir':
                if (totalNotAttending) {
                    totalNotAttending.textContent = parseInt(totalNotAttending.textContent) + 1;
                }
                break;
            case 'masih-ragu':
                if (totalMaybe) {
                    totalMaybe.textContent = parseInt(totalMaybe.textContent) + 1;
                }
                break;
        }
        
        // Save RSVP data
        this.saveRSVPData();
    }

    displayMessages() {
        // Create messages display area if it doesn't exist
        let messagesContainer = document.getElementById('messagesContainer');
        if (!messagesContainer) {
            messagesContainer = document.createElement('div');
            messagesContainer.id = 'messagesContainer';
            messagesContainer.style.cssText = `
                max-width: 600px;
                margin: 3rem auto;
                max-height: 400px;
                overflow-y: auto;
            `;
            
            const rsvpSection = document.getElementById('rsvp');
            rsvpSection.querySelector('.container').appendChild(messagesContainer);
        }

        // Display recent messages
        const recentMessages = this.messages.slice(0, 5);
        messagesContainer.innerHTML = recentMessages.map(msg => `
            <div class="message-item">
                <div class="message-name">${msg.name}</div>
                <div class="message-text">${msg.message}</div>
                <div class="message-date">${msg.date} - ${this.getAttendanceText(msg.attendance)}</div>
            </div>
        `).join('');
    }

    getAttendanceText(attendance) {
        switch(attendance) {
            case 'hadir': return 'Akan Hadir';
            case 'tidak-hadir': return 'Tidak Hadir';
            case 'masih-ragu': return 'Masih Ragu';
            default: return '';
        }
    }

    loadInitialData() {
        // Load and display initial RSVP stats
        const stats = this.loadRSVPData();
        document.getElementById('totalComments').textContent = this.messages.length;
        document.getElementById('totalAttending').textContent = stats.attending || 0;
        document.getElementById('totalNotAttending').textContent = stats.notAttending || 0;
        document.getElementById('totalMaybe').textContent = stats.maybe || 0;
        
        // Display messages
        this.displayMessages();
    }

    // Local storage methods
    loadMessages() {
        const stored = localStorage.getItem('wedding_messages');
        return stored ? JSON.parse(stored) : [];
    }

    saveMessages() {
        localStorage.setItem('wedding_messages', JSON.stringify(this.messages));
    }

    loadRSVPData() {
        const stored = localStorage.getItem('wedding_rsvp');
        return stored ? JSON.parse(stored) : {
            attending: 0,
            notAttending: 0,
            maybe: 0
        };
    }

    saveRSVPData() {
        const stats = {
            attending: parseInt(document.getElementById('totalAttending').textContent),
            notAttending: parseInt(document.getElementById('totalNotAttending').textContent),
            maybe: parseInt(document.getElementById('totalMaybe').textContent)
        };
        localStorage.setItem('wedding_rsvp', JSON.stringify(stats));
    }
}

// Initialize the wedding website
const wedding = new WeddingWebsite();

// Add required CSS animations
const additionalStyles = `
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    @keyframes slideInRight {
        from { transform: translateX(100%); }
        to { transform: translateX(0); }
    }
    
    @keyframes slideOutRight {
        from { transform: translateX(0); }
        to { transform: translateX(100%); }
    }
`;

const styleSheet = document.createElement('style');
styleSheet.textContent = additionalStyles;
document.head.appendChild(styleSheet);

// Export for global access
window.wedding = wedding;

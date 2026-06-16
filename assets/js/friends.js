// friends.js - JavaScript для страницы друзей

document.addEventListener('DOMContentLoaded', function() {
    console.log('Friends page loaded');

    // Элементы модального окна
    const addFriendBtn = document.getElementById('addFriendBtn');
    const addFriendModal = document.getElementById('addFriendModal');
    const cancelAddFriend = document.getElementById('cancelAddFriend');
    const addFriendForm = document.getElementById('addFriendForm');
    
    // Открытие модального окна
    if (addFriendBtn && addFriendModal) {
        addFriendBtn.addEventListener('click', function() {
            addFriendModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            
            // Фокус на поле ввода
            const friendIdInput = document.getElementById('friendId');
            if (friendIdInput) {
                setTimeout(() => friendIdInput.focus(), 100);
            }
        });
    }
    
    // Закрытие модального окна
    function closeModal() {
        if (addFriendModal) {
            addFriendModal.style.display = 'none';
            document.body.style.overflow = 'auto';
            
            if (addFriendForm) {
                addFriendForm.reset();
            }
        }
    }
    
    // Обработчики закрытия
    if (cancelAddFriend) {
        cancelAddFriend.addEventListener('click', closeModal);
    }
    
    // Закрытие по клику на крестик
    const modalCloseBtn = addFriendModal?.querySelector('.modal-close');
    if (modalCloseBtn) {
        modalCloseBtn.addEventListener('click', closeModal);
    }
    
    // Закрытие по клику вне окна
    if (addFriendModal) {
        addFriendModal.addEventListener('click', function(e) {
            if (e.target === addFriendModal) {
                closeModal();
            }
        });
    }
    
    // Закрытие по ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && addFriendModal && addFriendModal.style.display === 'flex') {
            closeModal();
        }
    });
    
    // Валидация формы
    if (addFriendForm) {
        addFriendForm.addEventListener('submit', function(e) {
            const friendIdInput = document.getElementById('friendId');
            if (friendIdInput) {
                const friendId = parseInt(friendIdInput.value);
                if (isNaN(friendId) || friendId <= 0) {
                    e.preventDefault();
                    alert('Пожалуйста, введите корректный ID пользователя');
                    friendIdInput.focus();
                    return false;
                }
            }
        });
    }
    
    // ===========================
    // Переключение вкладок
    // ===========================
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const tabName = this.getAttribute('data-tab');
            
            // Убираем активный класс у всех кнопок
            tabBtns.forEach(b => b.classList.remove('active'));
            
            // Добавляем активный класс текущей кнопке
            this.classList.add('active');
            
            // Скрываем все контенты
            tabContents.forEach(content => {
                content.classList.remove('active');
            });
            
            // Показываем нужный контент
            const targetContent = document.getElementById(tabName + '-tab');
            if (targetContent) {
                targetContent.classList.add('active');
            }
        });
    });
    
    // ===========================
    // Анимация для карточек
    // ===========================
    const friendCards = document.querySelectorAll('.friend-card, .request-card');
    
    // Функция для проверки видимости элемента
    function isElementInViewport(el) {
        const rect = el.getBoundingClientRect();
        return (
            rect.top >= 0 &&
            rect.left >= 0 &&
            rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
            rect.right <= (window.innerWidth || document.documentElement.clientWidth)
        );
    }
    
    // Добавляем анимацию появления для карточек
    function animateCards() {
        friendCards.forEach((card, index) => {
            if (isElementInViewport(card) && !card.classList.contains('animated')) {
                setTimeout(() => {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(20px)';
                    card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                    
                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'translateY(0)';
                        card.classList.add('animated');
                    }, 50);
                }, index * 50);
            }
        });
    }
    
    // Запускаем анимацию при загрузке и скролле
    animateCards();
    window.addEventListener('scroll', animateCards);
    
    // ===========================
    // Подтверждение удаления
    // ===========================
    const removeFriendBtns = document.querySelectorAll('button[name="remove_friend"]');
    removeFriendBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            const confirmed = confirm('Вы уверены, что хотите удалить этого друга?');
            if (!confirmed) {
                e.preventDefault();
                return false;
            }
        });
    });
});


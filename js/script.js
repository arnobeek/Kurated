// Main JavaScript functionality for Kurated

// Toggle between events and blogs on homepage
function toggleContent(section) {
    const eventsSection = document.getElementById('eventsSection');
    const blogsSection = document.getElementById('blogsSection');
    const eventsBtn = document.getElementById('eventsBtn');
    const blogsBtn = document.getElementById('blogsBtn');

    if (section === 'events') {
        eventsSection.style.display = 'block';
        blogsSection.style.display = 'none';
        eventsBtn.classList.add('active');
        blogsBtn.classList.remove('active');
    } else {
        eventsSection.style.display = 'none';
        blogsSection.style.display = 'block';
        blogsBtn.classList.add('active');
        eventsBtn.classList.remove('active');
    }
}

// Transport pairing functionality
function requestPair(broadcastId) {
    const pairBtn = document.getElementById(`pairBtn-${broadcastId}`);
    pairBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> In review...';
    pairBtn.disabled = true;
    
    // Simulate API call
    setTimeout(() => {
        // In a real app, this would be an AJAX call to the server
        alert('Pair request sent! You will be notified when the broadcast owner responds.');
    }, 1000);
}

// Like functionality
function toggleLike(itemId, type) {
    const likeBtn = document.getElementById(`likeBtn-${type}-${itemId}`);
    const likeCount = document.getElementById(`likeCount-${type}-${itemId}`);
    
    if (likeBtn.classList.contains('liked')) {
        likeBtn.classList.remove('liked');
        likeBtn.style.color = '';
        likeCount.textContent = parseInt(likeCount.textContent) - 1;
    } else {
        likeBtn.classList.add('liked');
        likeBtn.style.color = 'var(--danger)';
        likeCount.textContent = parseInt(likeCount.textContent) + 1;
    }
}

// Comment functionality
function submitComment(itemId, type) {
    const commentInput = document.getElementById(`commentInput-${type}-${itemId}`);
    const commentText = commentInput.value.trim();
    
    if (commentText) {
        // In a real app, this would be an AJAX call to save the comment
        const commentsContainer = document.getElementById(`comments-${type}-${itemId}`);
        const newComment = document.createElement('div');
        newComment.className = 'comment mb-2 p-2 bg-light rounded';
        newComment.innerHTML = `
            <strong>You</strong>
            <span class="text-muted ms-2">Just now</span>
            <p class="mb-0 mt-1">${commentText}</p>
        `;
        commentsContainer.appendChild(newComment);
        commentInput.value = '';
        
        // Update comment count
        const commentCount = document.getElementById(`commentCount-${type}-${itemId}`);
        commentCount.textContent = parseInt(commentCount.textContent) + 1;
    }
}

// Share functionality
function shareItem(itemId, type, title) {
    if (navigator.share) {
        navigator.share({
            title: title,
            text: `Check out this ${type} on Kurated!`,
            url: window.location.href,
        })
        .then(() => console.log('Successful share'))
        .catch((error) => console.log('Error sharing:', error));
    } else {
        // Fallback for browsers that don't support Web Share API
        alert(`Share this ${type}: ${title}`);
    }
}

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.style.borderColor = 'var(--danger)';
            isValid = false;
        } else {
            input.style.borderColor = '';
        }
    });
    
    return isValid;
}

// Image preview for file uploads
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    const file = input.files[0];
    const reader = new FileReader();
    
    reader.onloadend = function () {
        preview.src = reader.result;
        preview.style.display = 'block';
    }
    
    if (file) {
        reader.readAsDataURL(file);
    } else {
        preview.src = '';
        preview.style.display = 'none';
    }
}

// Initialize page functionality
document.addEventListener('DOMContentLoaded', function() {
    // Add loading states to buttons
    const buttons = document.querySelectorAll('button[type="submit"]');
    buttons.forEach(button => {
        button.addEventListener('click', function() {
            if (validateForm(this.closest('form').id)) {
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
                this.disabled = true;
            }
        });
    });
});
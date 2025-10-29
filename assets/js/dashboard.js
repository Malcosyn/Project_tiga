let currentBookId = null;

    function openBookModal(book) {
        currentBookId = book.id;
        
        // Populate modal with book data
        document.getElementById('modalBookTitle').textContent = book.title;
        document.getElementById('modalBookAuthor').textContent = 'by ' + book.author;
        document.getElementById('modalBookYear').textContent = book.publication_year;
        document.getElementById('modalBookCategory').textContent = book.category_name;
        document.getElementById('modalBookISBN').textContent = book.isbn;
        document.getElementById('modalBookBorrowCount').textContent = book.borrow_count + ' times';
        document.getElementById('modalBookAvailable').textContent = book.available + ' books';
        document.getElementById('modalBookQuantity').textContent = book.quantity + ' books';
        
        // Show modal
        document.getElementById('bookModal').style.display = 'flex';

        // Calculate and display dates
        const today = new Date();
        const dueDate = new Date();
        dueDate.setDate(today.getDate() + 14); // 2 weeks from now
        
        document.getElementById('modalBorrowDate').textContent = formatDate(today);
        document.getElementById('modalDueDate').textContent = formatDate(dueDate);
        
        // Set form book ID
        document.getElementById('formBookId').value = book.id;
        
        // Show modal
        document.getElementById('bookModal').style.display = 'flex';
    }

    function formatDate(date) {
        return date.toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
    }

    function closeBookModal() {
        document.getElementById('bookModal').style.display = 'none';
        currentBookId = null;
    }

    function confirmRent() {
        if (currentBookId) {
            // Here you can add AJAX call to process the rental
            alert('Renting book ID: ' + currentBookId);
            // You can redirect to rental processing page or make AJAX call
            // window.location.href = 'rent-process.php?book_id=' + currentBookId;
            
            closeBookModal();
        }
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('bookModal');
        if (event.target === modal) {
            closeBookModal();
        }
    }

    // Close modal with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeBookModal();
        }
    });

// Add this to your existing JavaScript
window.addEventListener('scroll', function() {
    const navbar = document.querySelector('.navbar');
    const scrollPosition = window.scrollY;
    
    if (scrollPosition > 100) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
});
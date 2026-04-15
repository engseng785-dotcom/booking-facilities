/**
 * School Facilities Booking System
 * Main JavaScript file
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Calendar functionality
    initCalendar();
    
    // Booking form functionality
    initBookingForm();
    
    // Image preview functionality
    initImagePreview();
});

/**
 * Initialize calendar functionality
 */
function initCalendar() {
    const calendarEl = document.getElementById('booking-calendar');
    if (!calendarEl) return;
    
    const today = new Date();
    let currentMonth = today.getMonth();
    let currentYear = today.getFullYear();
    
    // Initial render
    renderCalendar(currentMonth, currentYear);
    
    // Previous month button
    document.getElementById('prev-month').addEventListener('click', function() {
        currentMonth--;
        if (currentMonth < 0) {
            currentMonth = 11;
            currentYear--;
        }
        renderCalendar(currentMonth, currentYear);
    });
    
    // Next month button
    document.getElementById('next-month').addEventListener('click', function() {
        currentMonth++;
        if (currentMonth > 11) {
            currentMonth = 0;
            currentYear++;
        }
        renderCalendar(currentMonth, currentYear);
    });
    
    // Function to render calendar
    function renderCalendar(month, year) {
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const firstDay = new Date(year, month, 1).getDay();
        const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
        
        // Update header
        document.getElementById('calendar-month-year').textContent = `${monthNames[month]} ${year}`;
        
        const calendarDays = document.getElementById('calendar-days');
        calendarDays.innerHTML = '';
        
        // Create day headers
        const dayHeaders = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
        dayHeaders.forEach(day => {
            const dayHeader = document.createElement('div');
            dayHeader.className = 'calendar-day-header';
            dayHeader.textContent = day;
            calendarDays.appendChild(dayHeader);
        });
        
        // Create empty cells for days before the first day of the month
        for (let i = 0; i < firstDay; i++) {
            const emptyDay = document.createElement('div');
            emptyDay.className = 'calendar-day other-month';
            calendarDays.appendChild(emptyDay);
        }
        
        // Create cells for each day of the month
        for (let i = 1; i <= daysInMonth; i++) {
            const day = document.createElement('div');
            day.className = 'calendar-day';
            day.textContent = i;
            
            // Check if it's today
            if (year === today.getFullYear() && month === today.getMonth() && i === today.getDate()) {
                day.classList.add('today');
            }
            
            // Add data attributes
            day.dataset.date = `${year}-${String(month + 1).padStart(2, '0')}-${String(i).padStart(2, '0')}`;
            
            // Add click event
            day.addEventListener('click', function() {
                // Remove active class from all days
                document.querySelectorAll('.calendar-day').forEach(el => {
                    el.classList.remove('active');
                });
                
                // Add active class to selected day
                this.classList.add('active');
                
                // Update hidden input
                const dateInput = document.getElementById('booking-date');
                if (dateInput) {
                    dateInput.value = this.dataset.date;
                    
                    // If we have a facility ID, fetch available time slots
                    const facilityId = document.getElementById('facility-id');
                    if (facilityId && facilityId.value) {
                        fetchAvailableTimeSlots(facilityId.value, this.dataset.date);
                    }
                }
            });
            
            calendarDays.appendChild(day);
        }
    }
}

/**
 * Fetch available time slots for a facility on a specific date
 */
function fetchAvailableTimeSlots(facilityId, date) {
    const timeSlotsContainer = document.getElementById('time-slots');
    if (!timeSlotsContainer) return;
    
    // Show loading
    timeSlotsContainer.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';
    
    // Fetch available time slots
    fetch(`ajax/get_available_slots.php?facility_id=${facilityId}&date=${date}`)
        .then(response => response.json())
        .then(data => {
            timeSlotsContainer.innerHTML = '';
            
            if (data.length === 0) {
                timeSlotsContainer.innerHTML = '<div class="alert alert-info">No available time slots for this date.</div>';
                return;
            }
            
            // Create time slot buttons
            data.forEach(slot => {
                const timeSlot = document.createElement('div');
                timeSlot.className = 'time-slot available';
                timeSlot.textContent = `${slot.start} - ${slot.end}`;
                
                // Add data attributes
                timeSlot.dataset.start = slot.start_raw;
                timeSlot.dataset.end = slot.end_raw;
                
                // Add click event
                timeSlot.addEventListener('click', function() {
                    // Remove selected class from all time slots
                    document.querySelectorAll('.time-slot').forEach(el => {
                        el.classList.remove('selected');
                    });
                    
                    // Add selected class to this time slot
                    this.classList.add('selected');
                    
                    // Update hidden inputs
                    document.getElementById('start-time').value = this.dataset.start;
                    document.getElementById('end-time').value = this.dataset.end;
                });
                
                timeSlotsContainer.appendChild(timeSlot);
            });
        })
        .catch(error => {
            timeSlotsContainer.innerHTML = '<div class="alert alert-danger">Error loading time slots. Please try again.</div>';
            console.error('Error:', error);
        });
}

/**
 * Initialize booking form functionality
 */
function initBookingForm() {
    const bookingForm = document.getElementById('booking-form');
    if (!bookingForm) return;
    
    bookingForm.addEventListener('submit', function(e) {
        // Form validation
        const facilityId = document.getElementById('facility-id').value;
        const bookingDate = document.getElementById('booking-date').value;
        const startTime = document.getElementById('start-time').value;
        const endTime = document.getElementById('end-time').value;
        const purpose = document.getElementById('booking-purpose').value;
        
        if (!facilityId || !bookingDate || !startTime || !endTime || !purpose) {
            e.preventDefault();
            alert('Please fill in all required fields.');
            return false;
        }
        
        return true;
    });
    
    // Equipment selection
    const equipmentItems = document.querySelectorAll('.equipment-item');
    equipmentItems.forEach(item => {
        item.addEventListener('change', function() {
            const equipmentId = this.dataset.id;
            const quantityInput = document.getElementById(`equipment-quantity-${equipmentId}`);
            
            if (this.checked) {
                quantityInput.disabled = false;
            } else {
                quantityInput.disabled = true;
                quantityInput.value = 1;
            }
        });
    });
}

/**
 * Initialize image preview functionality
 */
function initImagePreview() {
    const imageInput = document.getElementById('image-upload');
    if (!imageInput) return;
    
    imageInput.addEventListener('change', function() {
        const preview = document.getElementById('image-preview');
        const file = this.files[0];
        
        if (file) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
            
            reader.readAsDataURL(file);
        } else {
            preview.src = '';
            preview.style.display = 'none';
        }
    });
} 
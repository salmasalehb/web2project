/* 
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/ClientSide/javascript.js to edit this template
 */

// JavaScript to handle form submission and row removal
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('.review-form');
            
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    // In a real application, this would send data to the server
                    // For now, we'll just remove the table row
                    const row = this.closest('tr');
                    row.style.opacity = '0';
                    setTimeout(() => {
                        row.remove();
                    }, 300);
                    
                    // Show a confirmation message
                    alert('Review submitted successfully!');
                });
            });
        });

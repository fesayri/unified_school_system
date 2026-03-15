/**
 * School Voting System - Main JS
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Auto-hide alerts after 4 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 4000);
    });

    // 2. Client-side Ballot Validation
    const ballotForm = document.getElementById('ballotForm');
    if (ballotForm) {
        ballotForm.addEventListener('submit', function(e) {
            const positions = document.querySelectorAll('.mb-5'); // Each position group
            let allVoted = true;

            positions.forEach(function(group) {
                const checked = group.querySelector('input[type="radio"]:checked');
                if (!checked) {
                    allVoted = false;
                    group.classList.add('border', 'border-danger', 'p-2', 'rounded');
                } else {
                    group.classList.remove('border', 'border-danger', 'p-2');
                }
            });

            if (!allVoted) {
                e.preventDefault();
                alert("Please select a candidate for all positions before submitting.");
            }
        });
    }

    // 3. Image Preview for Candidate Upload (Admin)
    const photoInput = document.getElementById('candidatePhoto');
    const photoPreview = document.getElementById('preview');
    if (photoInput && photoPreview) {
        photoInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    photoPreview.setAttribute('src', e.target.result);
                    photoPreview.classList.remove('d-none');
                }
                reader.readAsDataURL(file);
            }
        });
    }
});
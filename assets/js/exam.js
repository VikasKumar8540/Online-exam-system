// Exam Timer and Auto-submit functionality
class ExamTimer {
    constructor(durationMinutes, onTimeUp) {
        this.duration = durationMinutes * 60; // Convert to seconds
        this.remaining = this.duration;
        this.onTimeUp = onTimeUp;
        this.interval = null;
        this.isRunning = false;
    }

    start() {
        if (this.isRunning) return;

        this.isRunning = true;
        this.interval = setInterval(() => {
            this.remaining--;

            this.updateDisplay();

            if (this.remaining <= 0) {
                this.stop();
                if (this.onTimeUp) {
                    this.onTimeUp();
                }
            }
        }, 1000);
    }

    stop() {
        this.isRunning = false;
        if (this.interval) {
            clearInterval(this.interval);
            this.interval = null;
        }
    }

    updateDisplay() {
        const minutes = Math.floor(this.remaining / 60);
        const seconds = this.remaining % 60;

        const timerElement = document.getElementById('exam-timer');
        if (timerElement) {
            timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

            // Change color when time is running low
            if (this.remaining <= 300) { // 5 minutes
                timerElement.style.color = '#dc3545';
            } else if (this.remaining <= 600) { // 10 minutes
                timerElement.style.color = '#fd7e14';
            }
        }
    }

    getTimeRemaining() {
        return this.remaining;
    }
}

// Auto-submit exam when time is up
function autoSubmitExam() {
    // Show warning
    alert('Time is up! Your exam will be submitted automatically.');

    // Submit the form
    const form = document.getElementById('exam-form');
    if (form) {
        form.submit();
    }
}

// Initialize timer when page loads
document.addEventListener('DOMContentLoaded', function() {
    const timerElement = document.getElementById('exam-timer');
    if (timerElement) {
        const duration = parseInt(timerElement.dataset.duration) || 60; // Default 60 minutes

        const timer = new ExamTimer(duration, autoSubmitExam);
        timer.start();
    }
});

// Form validation for exam submission
function validateExamForm() {
    const questions = document.querySelectorAll('.question-item');
    let unanswered = 0;

    questions.forEach(question => {
        const checkedOption = question.querySelector('input[type="radio"]:checked');
        if (!checkedOption) {
            unanswered++;
        }
    });

    if (unanswered > 0) {
        return confirm(`You have ${unanswered} unanswered question(s). Do you want to submit anyway?`);
    }

    return true;
}

// Attach validation to exam form
document.addEventListener('DOMContentLoaded', function() {
    const examForm = document.getElementById('exam-form');
    if (examForm) {
        examForm.addEventListener('submit', function(e) {
            if (!validateExamForm()) {
                e.preventDefault();
            }
        });
    }
});
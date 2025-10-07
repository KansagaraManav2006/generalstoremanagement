// Image Slider Implementation with Error Handling
function initializeImageSlider() {
  // Check if slider elements exist before initializing
  const images = document.querySelectorAll(".image-slider img");
  const prevBtn = document.getElementById("prevBtn");
  const nextBtn = document.getElementById("nextBtn");
  
  // Exit early if slider elements don't exist on this page
  if (!images.length || !prevBtn || !nextBtn) {
    return; // Slider not needed on this page
  }
  
  let currentIndex = 0;

  function showImage(index) {
    // Validate index bounds
    if (index < 0 || index >= images.length) {
      console.warn(`Invalid image index: ${index}. Valid range: 0-${images.length - 1}`);
      return;
    }
    
    images.forEach((img, i) => {
      img.style.display = i === index ? "block" : "none";
    });
  }

  // Previous button event listener
  prevBtn.addEventListener("click", () => {
    currentIndex = (currentIndex - 1 + images.length) % images.length;
    showImage(currentIndex);
  });

  // Next button event listener
  nextBtn.addEventListener("click", () => {
    currentIndex = (currentIndex + 1) % images.length;
    showImage(currentIndex);
  });

  // Initialize slider - show first image
  showImage(currentIndex);
}

// Initialize slider when DOM is ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initializeImageSlider);
} else {
  // DOM already loaded
  initializeImageSlider();
}

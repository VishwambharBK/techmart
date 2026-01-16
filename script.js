let currentIndex = 0;
const images = document.querySelectorAll('.carousel-image');
const track = document.querySelector('.carousel-track');
const totalImages = images.length;

function showImage(index) {
    const offset = -index * 100;
    track.style.transform = `translateX(${offset}%)`;
}

function nextImage() {
    currentIndex = (currentIndex + 1) % totalImages;
    showImage(currentIndex);
}

setInterval(nextImage, 5000);
showImage(currentIndex);

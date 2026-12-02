$(function() {
	// banner
	var bannerSwiper = new Swiper('.banner-new .swiper-container', {
		loop: true,
		navigation: {
			nextEl: '.banner-new .swiper-button-next',
			prevEl: '.banner-new .swiper-button-prev',
		},
		pagination: {
			el: '.banner-new .swiper-pagination',
			clickable: true
		}
	});
})

//slick slider for related product
(function ($) {
    "use strict";
    $(document).ready(function () {
        let target = $('.abprf_area .related_area');
        target.find('.abp_grid').slick({
            dots: true,
            arrows: false,
            prevArrow: '.related_prev',
            nextArrow: '.related_next',
            infinite: true,
            centerMode: false,
            autoplay: true,
            autoplaySpeed: 4000,
            centerPadding: '0',
            slidesToShow: 3,
            slidesToScroll: 1,
            responsive: [
                {
                    breakpoint: 900,
                    settings: {
                        slidesToShow: 2,
                        slidesToScroll: 1,
                    }
                },
                {
                    breakpoint: 600,
                    settings: {
                        slidesToShow: 1,
                        slidesToScroll: 1,
                    }
                }
            ]
        });
        target.find('.related_prev').on('click', function () {
            target.find('.abp_grid').slick('slickPrev');
        });
        target.find('.related_next').on('click', function () {
            target.find('.abp_grid').slick('slickNext');
        });
    });
}(jQuery));
$(document).ready(function() {
    $('.footab').footable();

    $(".scdocfancy").click(function() {
        var $this = $(this);
        $.fancybox.open({
            href: $this.data('href'),
            type: 'iframe',
            maxWidth: 1200,
            maxHeight: 700,
            fitToView: false,
            width: '100%',
            height: '100%',
            autoSize: false,
            closeClick: false,
            openEffect: 'none',
            closeEffect: 'none',
            helpers: {
                overlay: {locked: false}
            }
        });
    });

});
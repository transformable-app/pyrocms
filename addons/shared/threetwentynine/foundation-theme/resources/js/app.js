$(document).foundation();

$(document).ready(function() {
    $('.btn').addClass('button');
    var country = $('#country');
    if (!country.val() && country.find('option[value="US"]').length) {
        country.val('US');
    }
});

/* Image picker for "Forum Ayarları": opens the media library, stores the attachment ID. */
(function ($) {
  $(document).on('click', '.kyf-image__pick', function (e) {
    e.preventDefault();
    var box = $(this).closest('.kyf-image');
    var frame = wp.media({ title: kyfAdmin.choose, library: { type: 'image' }, multiple: false });
    frame.on('select', function () {
      var file = frame.state().get('selection').first().toJSON();
      var url = (file.sizes && file.sizes.medium ? file.sizes.medium.url : file.url);
      box.find('input[type=hidden]').val(file.id);
      box.find('.kyf-image__preview').attr('src', url).prop('hidden', false);
    });
    frame.open();
  });
  $(document).on('click', '.kyf-image__reset', function (e) {
    e.preventDefault();
    var box = $(this).closest('.kyf-image');
    var original = box.data('default');
    box.find('input[type=hidden]').val('');
    box.find('.kyf-image__preview').attr('src', original || '').prop('hidden', !original);
  });
})(jQuery);

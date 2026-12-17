(function ($) {
  'use strict';
  $(function () {
    $('#abhpt-media').on('click', function () {
      var field = $('#abhpt_gallery');
      if (!window.wp || !wp.media) return;
      var frame = wp.media({title:'Bilder für den Rückblick auswählen',multiple:true,library:{type:'image'},button:{text:'Auswahl übernehmen'}});
      frame.on('open',function(){
        var selection=frame.state().get('selection');
        field.val().split(',').map(Number).filter(Boolean).forEach(function(id){var item=wp.media.attachment(id);item.fetch();selection.add(item);});
      });
      frame.on('select',function(){field.val(frame.state().get('selection').pluck('id').slice(0,40).join(','));});
      frame.open();
    });
  });
})(jQuery);

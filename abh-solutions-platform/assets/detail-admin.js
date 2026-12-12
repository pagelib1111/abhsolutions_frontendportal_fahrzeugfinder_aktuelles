(function($){'use strict';$(function(){
  $('[data-abh-gallery-admin]').each(function(){var $root=$(this),$input=$root.find('input[type=hidden]'),$preview=$root.find('[data-abh-gallery-preview]'),frame;
    $root.on('click','[data-abh-gallery-pick]',function(){
      frame=wp.media({title:'Fahrzeugbilder auswählen (max. 12)',library:{type:'image'},multiple:true,button:{text:'Galerie übernehmen'}});
      frame.on('open',function(){var selection=frame.state().get('selection');$input.val().split(',').filter(Boolean).forEach(function(id){var a=wp.media.attachment(Number(id));a.fetch();selection.add(a);});});
      frame.on('select',function(){var items=frame.state().get('selection').toJSON().slice(0,12);$input.val(items.map(function(a){return a.id;}).join(','));$preview.empty();items.forEach(function(a){$preview.append($('<img>',{src:a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url,alt:a.alt||'',width:100,height:100}));});});frame.open();
    });
    $root.on('click','[data-abh-gallery-clear]',function(){$input.val('');$preview.empty();});
  });
});})(jQuery);

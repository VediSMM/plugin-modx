(function () {
  var shortenId = 'vedismm-shorten-links';
  var sourceId = 'vedismm-add-source';
  var encode = Ext.util.Format.htmlEncode;

  function message(key, id) {
    return {
      xtype: 'box',
      autoEl: {tag: 'p', id: id || 'vedismm-' + key, style: 'margin:4px 0 10px;overflow-wrap:anywhere', html: encode(_('vedismm.' + key))}
    };
  }

  function submit(button) {
    var config = window.VediSMMConfig;
    var shorten = Ext.getCmp(shortenId).getValue();
    var source = Ext.getCmp(sourceId).getValue();
    var result = Ext.get('vedismm-result').dom;
    result.textContent = _('vedismm.sending');
    button.disable();
    // MODx.Ajax does not fire its failure listener for an empty network response.
    var timer = setTimeout(function () {
      finish(_('vedismm.failed'));
    }, 20000);

    function finish(text) {
      clearTimeout(timer);
      result.textContent = text;
      button.enable();
    }

    MODx.Ajax.request({
      url: config.connectorUrl,
      method: 'POST',
      timeout: 18000,
      auth: MODx.siteId,
      params: {
        action: 'submit',
        resource_id: String(config.resourceId),
        publish_action: 'draft',
        'tracking[vk_message_button]': Ext.getCmp('vedismm-vk-message').getValue() ? '1' : '0',
        'tracking[shorten_links]': shorten ? '1' : '0',
        'tracking[add_source]': shorten && source ? '1' : '0'
      },
      listeners: {
        success: {fn: function (response) {
          var id = response.object && response.object.post_id;
          if (!/^[1-9][0-9]*$/.test(String(id))) {
            finish(_('vedismm.failed'));
            return;
          }
          finish(_('vedismm.submitted') + ' ');
          Ext.DomHelper.append(result, {
            tag: 'a', href: 'https://vedismm.ru/app/posts/' + id + '/edit',
            target: '_blank', rel: 'noopener noreferrer', html: encode(_('vedismm.open'))
          });
        }},
        failure: {fn: function (response) {
          finish(response.message || _('vedismm.failed'));
        }}
      }
    });
  }

  function mount(column) {
    if (Ext.getCmp('vedismm-tracking-options')) {
      return;
    }
    var config = window.VediSMMConfig;
    var items = [];
    if (!config.configured || !config.resourceId) {
      items.push(message(config.configured ? 'save_first' : 'setup'));
    } else {
      items.push({xtype: 'box', autoEl: {tag: 'a', href: 'https://vedismm.ru/app/audience',
        target: '_blank', rel: 'noopener noreferrer', html: encode(_('vedismm.audience'))}});
      items.push(message('description'), {
        xtype: 'xcheckbox', id: shortenId, hideLabel: true,
        name: 'tracking[shorten_links]', inputValue: '1',
        boxLabel: _('vedismm.shorten_links'),
        listeners: {
          render: function (field) {
            field.getEl().dom.setAttribute('aria-describedby', 'vedismm-shorten-links-help');
          },
          check: function (field, checked) {
            var source = Ext.getCmp(sourceId);
            if (!source) { return; }
            source.setDisabled(!checked);
            if (!checked) { source.setValue(false); }
          }
        }
      }, message('shorten_links_help', 'vedismm-shorten-links-help'), {
        xtype: 'xcheckbox', id: sourceId, hideLabel: true,
        name: 'tracking[add_source]', inputValue: '1', disabled: true,
        boxLabel: _('vedismm.add_source'),
        listeners: {
          render: function (field) {
            field.getEl().dom.setAttribute('aria-describedby', 'vedismm-add-source-help');
          }
        }
      }, message('add_source_help', 'vedismm-add-source-help'), {
        xtype: 'xcheckbox', id: 'vedismm-vk-message', hideLabel: true,
        name: 'tracking[vk_message_button]', inputValue: '1', boxLabel: _('vedismm.vk_message_button')
      }, message('vk_message_help'), {
        xtype: 'button', cls: 'primary-button', text: _('vedismm.send'), handler: submit
      }, {
        xtype: 'box', autoEl: {tag: 'p', id: 'vedismm-result', style: 'margin:8px 0', role: 'status', 'aria-live': 'polite'}
      });
    }
    items.push({
      xtype: 'box',
      autoEl: {
        tag: 'a', href: 'https://vedismm.ru/app/calendar', target: '_blank',
        rel: 'noopener noreferrer', html: encode(_('vedismm.workspace'))
      }
    });
    column.add({
      xtype: 'fieldset', id: 'vedismm-tracking-options',
      title: '<img src="' + encode(config.iconUrl) + '" alt="" width="20" height="20" style="vertical-align:middle"> ' + encode(_('vedismm')),
      autoHeight: true, items: items
    });
    if (column.rendered) { column.doLayout(); }
  }

  Ext.onReady(function () {
    Ext.ComponentMgr.onAvailable('modx-resource-main-right', function (column) {
      if (column.rendered) { mount(column); }
      else { column.on('beforerender', mount); }
    });
  });
}());

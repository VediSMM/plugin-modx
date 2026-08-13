(function () {
  window.VediSMMConfig = window.VediSMMConfig || {};
  var shortenId = 'vedismm-shorten-links';
  var sourceId = 'vedismm-add-source';

  function isChecked(id) {
    var field = Ext.getCmp(id);
    return Boolean(field && field.getValue());
  }

  window.VediSMMSubmitResource = function (resourceId, publishAction) {
    return MODx.Ajax.request({
      url: window.VediSMMConfig.connectorUrl || '',
      params: {
        action: 'submit',
        resource_id: String(resourceId),
        publish_action: publishAction || 'draft',
        'tracking[shorten_links]': isChecked(shortenId) ? '1' : '0',
        'tracking[add_source]': isChecked(sourceId) ? '1' : '0'
      },
      listeners: {
        success: {
          fn: function () {
            MODx.msg.status({ title: _('success'), message: _('vedismm.submitted') });
          }
        }
      }
    });
  };

  Ext.onReady(function () {
    Ext.ComponentMgr.onAvailable('modx-resource-main-right', function (column) {
      column.on('beforerender', function () {
        if (Ext.getCmp('vedismm-tracking-options')) {
          return;
        }

        column.add({
          xtype: 'fieldset',
          id: 'vedismm-tracking-options',
          title: _('vedismm.tracking'),
          autoHeight: true,
          items: [{
            xtype: 'xcheckbox',
            id: shortenId,
            name: 'tracking[shorten_links]',
            inputValue: '1',
            fieldLabel: _('vedismm.shorten_links'),
            boxLabel: _('vedismm.shorten_links'),
            listeners: {
              render: function (field) {
                field.getEl().dom.setAttribute('aria-describedby', 'vedismm-shorten-links-help');
              },
              check: function (field, checked) {
                var source = Ext.getCmp(sourceId);
                if (!source) {
                  return;
                }
                source.setDisabled(!checked);
                if (!checked) {
                  source.setValue(false);
                }
                if (source.rendered) {
                  source.getEl().dom.setAttribute('aria-disabled', checked ? 'false' : 'true');
                }
              }
            }
          }, {
            xtype: 'box',
            autoEl: {
              tag: 'p',
              id: 'vedismm-shorten-links-help',
              cls: 'desc-under',
              html: Ext.util.Format.htmlEncode(_('vedismm.shorten_links_help'))
            }
          }, {
            xtype: 'xcheckbox',
            id: sourceId,
            name: 'tracking[add_source]',
            inputValue: '1',
            disabled: true,
            fieldLabel: _('vedismm.add_source'),
            boxLabel: _('vedismm.add_source'),
            listeners: {
              render: function (field) {
                field.getEl().dom.setAttribute('aria-describedby', 'vedismm-add-source-help');
                field.getEl().dom.setAttribute('aria-disabled', 'true');
              }
            }
          }, {
            xtype: 'box',
            autoEl: {
              tag: 'p',
              id: 'vedismm-add-source-help',
              cls: 'desc-under',
              html: Ext.util.Format.htmlEncode(_('vedismm.add_source_help'))
            }
          }, {
            xtype: 'button',
            text: _('vedismm.send'),
            handler: function () {
              window.VediSMMSubmitResource(window.VediSMMConfig.resourceId || 0, 'draft');
            }
          }]
        });

        var panel = Ext.getCmp('modx-panel-resource');
        if (panel && panel.getForm) {
          panel.getForm().add(Ext.getCmp(shortenId), Ext.getCmp(sourceId));
        }
        column.doLayout();
      });
    });
  });
}());

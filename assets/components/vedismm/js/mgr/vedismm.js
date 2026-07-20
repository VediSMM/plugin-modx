(function () {
  window.VediSMMConfig = window.VediSMMConfig || {};
  window.VediSMMSubmitResource = function (resourceId, action) {
    return fetch(window.VediSMMConfig.connectorUrl || '', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({
        action: 'submit',
        resource_id: String(resourceId),
        csrf_token: window.VediSMMConfig.csrfToken || '',
        publish_action: action || 'draft'
      })
    });
  };
}());

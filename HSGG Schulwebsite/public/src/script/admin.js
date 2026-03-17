function showDeleteConfirm(id, name) {
    document.getElementById('delUser').value = id;
    document.getElementById('delText').innerText =
        'Account von "' + name + '" wirklich löschen?';
    document.getElementById('delBox').style.display = 'block';
}

function hideDel() {
    document.getElementById('delBox').style.display = 'none';
}


    function showResetPassword(id, name) {
    document.getElementById('pwUserId').value = id;
    document.getElementById('pwUserText').innerText =
    'Neues Passwort für: ' + name;
    document.getElementById('pwModal').style.display = 'block';
}

    function hidePwModal() {
    document.getElementById('pwModal').style.display = 'none';
}


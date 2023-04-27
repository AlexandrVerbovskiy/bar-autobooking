function post(url, data, callback = null, preErrorCallback = null) {
    const baseCallback = (data) => {
        if (data["error"]) {
            if(preErrorCallback) preErrorCallback();
            showError(data["message"]);
            window.scrollTo({top: 0, behavior: 'smooth'});
        } else {
            if (data["message"]) showSuccess(data["message"]);
            if (callback) callback(data);
        }
    }

    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify(data)
    }).then(res => res.json()).then(baseCallback).catch(e => console.log(e.message))
}

function get(url, callback = null) {
    const baseCallback = (data) => {
        if (data["error"]) {
            showError(data["message"])
        } else {
            if (data["message"]) showSuccess(data["message"]);
            if (callback) callback(data);
        }
    }

    fetch(url, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    }).then(res => res.json()).then(baseCallback).catch(e => console.log(e.message))
}

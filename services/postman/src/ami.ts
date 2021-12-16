const AmiClient = require('asterisk-ami-client');
let client = new AmiClient();

client.connect(
    'zvonok',
    '2q8FOnyVrDOe',
    {
        host: '62.84.121.224',
        port: 5038
    }).then(amiConnection => {
    client
        .on('connect', () => console.log('connect'))
        .on('event', event => console.log(event))
        .on('data', chunk => console.log(chunk))
        .on('response', response => console.log(response))
        .on('disconnect', () => console.log('disconnect'))
        .on('reconnection', () => console.log('reconnection'))
        .on('internalError', error => console.log(error))
        .action({
            Action: 'Ping'
        });

}).catch(error => console.log(error));
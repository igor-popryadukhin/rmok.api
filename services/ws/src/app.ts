import debug, { Debugger } from 'debug';
import { createServer } from 'http';
import { Server, Socket } from 'socket.io';
import { $axios } from './axios';
import { usersList } from './index';

const httpServer = createServer();
const io = new Server(httpServer, {
    path: '/ws',
    transports: ['websocket', 'polling'],
    cors: {
        origin: true
    }
});

const appLog: Debugger = debug('app');

appLog('App started.');

// io.use(async (socket, next) => {
//     console.log(socket.handshake.auth.token)
//     next()
// });

io.on('connection', (socket: Socket) => {
    const appLogClient: Debugger = appLog.extend('client-' + socket.id);
    appLog('Client ' + socket.id + ' connected.');

    // Сохраняю параметры подключения
    usersList.set(socket.id, {});
    accountOnline('true', socket.handshake.auth.token);

    socket.on('disconnect', async () => {
        if (usersList.has(socket.id)) {
            usersList.delete(socket.id)
            appLog('Client ' + socket.id + ' disconnect.')
        }

        accountOnline('false', socket.handshake.auth.token);
    })

    socket.on('message', async (data: any) => {
        appLogClient('%O', data)
        usersList.set(socket.id, data)
    });
});

httpServer.listen(process.env.WS_PORT || 4040);

/**
 *
 * @param value
 * @param token
 */
function accountOnline(value: 'true' | 'false', token: string) {
    $axios.get(`/account/online/${value}`, {
        headers: { Authorization: `Bearer ${token}` }
    }).catch((reason) => (appLog('%O', reason)));
}
import {AxiosRequestConfig} from 'axios';
import { createServer } from 'http';
import { Server, Socket } from 'socket.io';
const { Table } = require('console-table-printer');

require('dotenv').config({
  path: '.env',
  encoding: 'utf-8'
});

// Plugins
import { $axios } from './axios';

interface DataInterface {
  socket?: Socket;
  [key: string]: any;
}

const httpServer = createServer();
const io = new Server(httpServer, {
  path: '/activity',
  transports: ['websocket']
});

const usersList = new Map<string, DataInterface>();

io.on('connection', (socket: Socket) => {
  set(socket.id, {
    socket
  })

  tableRender() // Вывод таблицы в консоль
  beginAction(socket) // Начало записи действия

  socket.on('disconnect', async () => {
    endAction(socket);
    removeRegistration(socket);
    tableRender();
  })

  // Регистрация активности
  socket.on('activity', (data: any) => {
    // console.log(data)
  })
});

httpServer.listen(process.env.PORT);

/**
 * Отобразить активных клиентов в консоли
 */
function tableRender() {
  console.clear();
  const table = new Table();
  usersList.forEach((value, key) => {
    table.addRow({
      id: key,
      address: value.socket.handshake.address,
      action: value.socket.handshake.query.type,
      time: value.socket.handshake.time
    });
  })
  table.printTable();
}

/**
 * Начать действие
 * @param socket
 */
function beginAction(socket: Socket) {
  apiCall({
    method: 'PUT',
    url: '/system/activity',
    data: {
      type: socket.handshake.query.type
    }
  }, socket)
      .then(value => {
        if ([201].includes(value.status)) {
          set(socket.id, {
            id: value.data.id
          })
        }
      }).catch(reason => {
    console.log(reason)
  })
}

/**
 * Завершить действие
 * @param socket
 */
function endAction(socket: Socket) {
  if (usersList.has(socket.id)) {
    apiCall({
      method: 'PUT',
      url: '/system/activity',
      data: {
        id: usersList.get(socket.id).id
      }
    }, socket)
        .catch((reason) => {
          console.log(reason)
        })
  }
}

/**
 *
 * @param config
 * @param socket
 */
function apiCall(config: AxiosRequestConfig, socket: Socket) {
  if (!config.headers) {
    config.headers = {}
  }
  config.headers.Authorization = `Bearer ${socket.handshake.auth.token}`
  return $axios.request(config)
}


/**
 * @param key
 * @param data
 */
function set(key: string, data: DataInterface) {
  if (!usersList.has(key)) {
    usersList.set(key, data)
  } else {
    // Обновить
    usersList.set(key, Object.assign(usersList.get(key), data))
  }
}


/**
 * @param socket
 */
function removeRegistration(socket: Socket) {
  if (usersList.has(socket.id)) {
    usersList.delete(socket.id)
  }
}


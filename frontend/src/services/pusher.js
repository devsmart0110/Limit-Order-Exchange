import Pusher from 'pusher-js'

let pusher = null
let channels = {}

export function initializePusher(userId, token) {
  if (pusher) {
    pusher.disconnect()
  }

  pusher = new Pusher(import.meta.env.VITE_PUSHER_APP_KEY || 'your-app-key', {
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER || 'mt1',
    authEndpoint: `${import.meta.env.VITE_API_URL || 'http://localhost:8000'}/broadcasting/auth`,
    auth: {
      headers: {
        Authorization: `Bearer ${token}`,
      },
    },
  })

  const channel = pusher.subscribe(`private-user.${userId}`)
  channels[userId] = channel

  return channel
}

export function subscribeToChannel(userId, event, callback) {
  const channel = channels[userId]
  if (channel) {
    channel.bind(event, callback)
  }
}

export function unsubscribeFromChannel(userId, event) {
  const channel = channels[userId]
  if (channel) {
    channel.unbind(event)
  }
}

export function disconnectPusher() {
  if (pusher) {
    pusher.disconnect()
    pusher = null
    channels = {}
  }
}


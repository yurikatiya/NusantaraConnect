import bcrypt from 'bcryptjs';
import { MongoClient, ObjectId } from 'mongodb';

const uri = process.env.MONGODB_URI ?? 'mongodb://127.0.0.1:27017';
const databaseName = process.env.MONGODB_DATABASE ?? 'nusantara_connect';
const client = new MongoClient(uri);

const postTexts = [
    'Pagi ini udara terasa sejuk di kota.',
    'Belajar MongoDB ternyata seru sekali.',
    'Rekomendasi tempat makan terbaik hari ini.',
    'Proyek NusantaraConnect mulai berjalan.',
    'Momen kecil yang layak disimpan.',
    'Kopi, kode, dan ide baru.',
    'Menjelajahi keindahan Indonesia.',
    'Tips produktivitas untuk mahasiswa.',
    'Foto perjalanan akhir pekan.',
    'Satu langkah lebih dekat menuju tujuan.',
];

const cities = [
    ['Jakarta', -6.200, 106.816],
    ['Bandung', -6.917, 107.619],
    ['Surabaya', -7.257, 112.752],
    ['Yogyakarta', -7.795, 110.369],
    ['Bali', -8.409, 115.188],
];

function dateAtDayOffset(dayOffset) {
    const date = new Date();
    date.setUTCDate(date.getUTCDate() - dayOffset);
    date.setUTCHours(12, 0, 0, 0);

    return date;
}

function dateAtHourOffset(hourOffset) {
    const date = new Date();
    date.setUTCHours(date.getUTCHours() - hourOffset, 0, 0, 0);

    return date;
}

function makeAuthor(user) {
    return {
        id: user._id.toHexString(),
        username: user.username,
        display_name: user.display_name,
        avatar_url: user.avatar_url,
    };
}

async function main() {
    await client.connect();
    const db = client.db(databaseName);
    await db.dropDatabase();

    const usersCollection = db.collection('users');
    const postsCollection = db.collection('posts');
    const commentsCollection = db.collection('comments');
    const followsCollection = db.collection('follows');
    const notificationsCollection = db.collection('notifications');

    const passwordHash = bcrypt.hashSync('password123', 10).replace('$2b$', '$2y$');
    const users = Array.from({ length: 20 }, (_, index) => {
        const id = new ObjectId();
        const username = `user${String(index + 1).padStart(2, '0')}`;

        return {
            _id: id,
            username,
            display_name: `Nusantara User ${index + 1}`,
            email: `${username}@example.com`,
            password: passwordHash,
            bio: `Profil simulasi pengguna ${index + 1}.`,
            avatar_url: `https://i.pravatar.cc/160?img=${index + 1}`,
            stats: {
                posts_count: 0,
                followers_count: 0,
                following_count: 0,
            },
            created_at: dateAtDayOffset(120 - index),
            updated_at: dateAtDayOffset(120 - index),
        };
    });

    await usersCollection.insertMany(users);

    const posts = Array.from({ length: 50 }, (_, index) => {
        const author = users[index % users.length];
        const city = cities[index % cities.length];
        const createdAt = index < 10
            ? dateAtHourOffset(index)
            : dateAtDayOffset(60 - Math.floor(index / 2));

        return {
            _id: new ObjectId(),
            author_id: author._id,
            author: makeAuthor(author),
            text: `${postTexts[index % postTexts.length]} #nusantara #day${index + 1}`,
            media: index % 3 === 0
                ? [`https://picsum.photos/seed/nusantara-${index + 1}/900/650`]
                : [],
            hashtags: ['nusantara', `day${index + 1}`],
            location: {
                type: 'Point',
                coordinates: [
                    city[2] + (index % 10) * 0.001,
                    city[1] + (index % 10) * 0.001,
                ],
                name: city[0],
            },
            counters: {
                likes: (index * 7) % 31,
                comments: 0,
                shares: (index * 3) % 13,
            },
            latest_comments: [],
            created_at: createdAt,
            updated_at: createdAt,
        };
    });

    await postsCollection.insertMany(posts);

    const comments = Array.from({ length: 150 }, (_, index) => {
        const post = posts[index % posts.length];
        const author = users[(index * 3) % users.length];
        const createdAt = dateAtDayOffset(30 - Math.floor(index / 5));

        return {
            _id: new ObjectId(),
            post_id: post._id,
            author_id: author._id,
            author: makeAuthor(author),
            text: `Komentar simulasi ${index + 1}: kontennya menarik dan inspiratif.`,
            created_at: createdAt,
            updated_at: createdAt,
        };
    });

    await commentsCollection.insertMany(comments);

    const commentsByPost = new Map();
    for (const comment of comments) {
        const key = comment.post_id.toHexString();
        const list = commentsByPost.get(key) ?? [];
        list.push({
            _id: comment._id,
            author: comment.author,
            text: comment.text,
            created_at: comment.created_at,
        });
        commentsByPost.set(key, list);
    }

    for (const post of posts) {
        const postComments = commentsByPost.get(post._id.toHexString()) ?? [];
        post.latest_comments = postComments.slice(-3);
        post.counters.comments = postComments.length;
        await postsCollection.updateOne(
            { _id: post._id },
            {
                $set: {
                    latest_comments: post.latest_comments,
                    'counters.comments': post.counters.comments,
                },
            }
        );
    }

    const follows = Array.from({ length: 100 }, (_, index) => {
        const followerIndex = index % users.length;
        const offset = 1 + Math.floor(index / users.length);
        const followingIndex = (followerIndex + offset) % users.length;

        return {
            _id: new ObjectId(),
            follower_id: users[followerIndex]._id,
            following_id: users[followingIndex]._id,
            created_at: dateAtDayOffset(90 - index),
            updated_at: dateAtDayOffset(90 - index),
        };
    });

    await followsCollection.insertMany(follows);

    const notifications = Array.from({ length: 100 }, (_, index) => {
        const actor = users[index % users.length];
        const recipient = users[(index + 7) % users.length];
        const post = posts[index % posts.length];
        const type = ['like', 'comment', 'follow'][index % 3];
        const createdAt = dateAtDayOffset(20 - Math.floor(index / 5));
        const expireAt = new Date(createdAt);
        expireAt.setUTCDate(expireAt.getUTCDate() + 30);

        return {
            _id: new ObjectId(),
            recipient_id: recipient._id,
            actor: makeAuthor(actor),
            type,
            target_type: type === 'follow' ? 'user' : 'post',
            target_id: type === 'follow' ? actor._id : post._id,
            read_at: index % 4 === 0 ? dateAtDayOffset(10) : null,
            created_at: createdAt,
            updated_at: createdAt,
            expire_at: expireAt,
        };
    });

    await notificationsCollection.insertMany(notifications);

    for (const user of users) {
        const postsCount = posts.filter((post) => post.author_id.equals(user._id)).length;
        const followersCount = follows.filter((follow) => follow.following_id.equals(user._id)).length;
        const followingCount = follows.filter((follow) => follow.follower_id.equals(user._id)).length;

        await usersCollection.updateOne(
            { _id: user._id },
            {
                $set: {
                    'stats.posts_count': postsCount,
                    'stats.followers_count': followersCount,
                    'stats.following_count': followingCount,
                },
            }
        );
    }

    await usersCollection.createIndex(
        { username: 1 },
        { unique: true, name: 'username_unique' }
    );
    await usersCollection.createIndex(
        { email: 1 },
        { unique: true, name: 'email_unique' }
    );
    await usersCollection.createIndex(
        { username: 'text', display_name: 'text' },
        { name: 'user_text_search' }
    );
    await postsCollection.createIndex(
        { author_id: 1, created_at: -1 },
        { name: 'author_timeline' }
    );
    await postsCollection.createIndex(
        { hashtags: 1, created_at: -1 },
        { name: 'hashtag_timeline' }
    );
    await postsCollection.createIndex(
        { created_at: -1, _id: -1 },
        { name: 'global_timeline' }
    );
    await postsCollection.createIndex(
        { location: '2dsphere' },
        { name: 'post_location' }
    );
    await followsCollection.createIndex(
        { follower_id: 1, following_id: 1 },
        { unique: true, name: 'follow_unique' }
    );
    await commentsCollection.createIndex(
        { post_id: 1, created_at: -1 },
        { name: 'post_comments' }
    );
    await notificationsCollection.createIndex(
        { recipient_id: 1, created_at: -1 },
        { name: 'recipient_notifications' }
    );
    await notificationsCollection.createIndex(
        { expire_at: 1 },
        { expireAfterSeconds: 0, name: 'notification_ttl_30_days' }
    );

    console.log('Seed NusantaraConnect selesai.');
    console.log(JSON.stringify({
        users: await usersCollection.countDocuments(),
        posts: await postsCollection.countDocuments(),
        comments: await commentsCollection.countDocuments(),
        follows: await followsCollection.countDocuments(),
        notifications: await notificationsCollection.countDocuments(),
    }, null, 2));
}

main()
    .catch((error) => {
        console.error(error);
        process.exitCode = 1;
    })
    .finally(async () => {
        await client.close();
    });
